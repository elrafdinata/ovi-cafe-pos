<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Services\EscPos;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab  = $request->query('tab', 'active');
        $q    = trim((string) $request->query('q', ''));
        $date = $request->query('date') ?: now()->toDateString();

        if (! in_array($tab, ['active', 'today', 'done', 'cancelled'], true)) {
            $tab = 'active';
        }

        $query = Order::with('table')->withCount('items')->latest();

        if ($q !== '') {
            // Pencarian: semua tanggal dan status
            $query->where(function ($w) use ($q) {
                $w->where('order_number', 'like', "%{$q}%")
                  ->orWhere('customer_name', 'like', "%{$q}%")
                  ->orWhere('customer_phone', 'like', "%{$q}%");
            });
        } elseif ($tab === 'active') {
            $query->whereIn('status', OrderWorkflow::ACTIVE);
        } elseif ($tab === 'today') {
            $query->whereDate('created_at', $date);
        } elseif ($tab === 'done') {
            $query->where('status', 'COMPLETED')->whereDate('created_at', $date);
        } else {
            $query->where('status', 'CANCELLED')->whereDate('created_at', $date);
        }

        return view('orders.index', [
            'orders' => $query->limit(100)->get(),
            'tab'    => $tab,
            'q'      => $q,
            'date'   => $date,
        ]);
    }

    public function show(Order $order, OrderWorkflow $workflow)
    {
        $order->load(['items.modifiers', 'payments', 'statusHistories.user', 'table', 'creator']);

        // Bill-bill yang terkait (hasil pisah bill): bill awal + semua pisahannya
        $rootId  = $order->parent_order_id ?: $order->id;
        $related = Order::where(function ($q) use ($rootId) {
                $q->where('id', $rootId)->orWhere('parent_order_id', $rootId);
            })
            ->where('id', '!=', $order->id)
            ->with('payments')
            ->orderBy('id')
            ->get();

        return view('orders.show', [
            'order'   => $order,
            'next'    => $workflow->allowedNext($order),
            'related' => $related,
        ]);
    }

    public function status(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'to' => ['required', Rule::in(['CONFIRMED', 'PREPARING', 'READY', 'COMPLETED'])],
        ], Msg::messages(), ['to' => 'Status']);

        try {
            $workflow->advance($order, $data['to'], $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status pesanan diperbarui.');
    }

    public function cancel(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:150'],
        ], Msg::messages(), ['reason' => 'Alasan pembatalan']);

        try {
            $workflow->cancel($order, trim($data['reason']), $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        $order->refresh();
        Audit::log('order.cancelled', 'Batalkan pesanan ' . $order->order_number . ': ' . trim($data['reason'])
            . ($order->payment_status === 'REFUNDED' ? ' (sudah ada pembayaran — uang dikembalikan)' : ''), $order);

        return back()->with('success', 'Pesanan dibatalkan.');
    }

    public function pay(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'method'   => ['required', Rule::in(['CASH', 'QRIS', 'TRANSFER'])],
            'received' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'amount'   => ['nullable', 'integer', 'min:1', 'max:1000000000'],
        ], Msg::messages(), ['method' => 'Metode bayar', 'received' => 'Uang diterima', 'amount' => 'Jumlah bayar']);

        try {
            $res = $workflow->pay(
                $order,
                $data['method'],
                (int) ($data['received'] ?? 0),
                $request->user(),
                isset($data['amount']) ? (int) $data['amount'] : null
            );
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::log(
            'order.paid',
            ($res['paid'] ? 'Lunas ' : 'Bayar sebagian ') . $order->order_number . ' via ' . $data['method']
                . ' Rp ' . number_format($res['amount'], 0, ',', '.')
                . ($res['paid'] ? '' : ' (sisa Rp ' . number_format($res['remaining'], 0, ',', '.') . ')'),
            $order
        );

        if ($res['paid']) {
            $msg = 'Pesanan lunas.' . ($res['change'] > 0 ? ' Kembalian Rp ' . number_format($res['change'], 0, ',', '.') . '.' : '');
        } else {
            $msg = 'Pembayaran Rp ' . number_format($res['amount'], 0, ',', '.') . ' dicatat. Sisa tagihan Rp '
                . number_format($res['remaining'], 0, ',', '.') . '.'
                . ($res['change'] > 0 ? ' Kembalian Rp ' . number_format($res['change'], 0, ',', '.') . '.' : '');
        }

        return back()->with('success', $msg);
    }

    /** Langkah 9b: pisah bill (item yang dipilih pindah ke bill baru). */
    public function split(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'moves'   => ['required', 'array', 'max:100'],
            'moves.*' => ['nullable', 'integer', 'min:0', 'max:99'],
        ], ['moves.required' => 'Pilih item yang akan dipindah ke bill baru.'], ['moves' => 'Item']);

        try {
            $child = $service->splitBill($order, $data['moves'], $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::log('order.split', 'Pisah bill ' . $order->order_number . ' -> ' . $child->order_number, $order);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Bill baru dibuat: ' . $child->order_number . '. Buka dari daftar "Bill terkait" di bawah untuk membayarnya.');
    }

    /** Halaman cetak (struk / KOT / keduanya) — ukuran mengikuti pengaturan kertas. */
    public function print(Order $order, string $doc)
    {
        abort_unless(in_array($doc, ['receipt', 'kot', 'both', 'bill'], true), 404);

        $order->load(['items.modifiers', 'payments', 'table', 'creator']);

        return view('orders.print', [
            'round'  => request()->integer('round') ?: null,
            'order'  => $order,
            'doc'    => $doc,
            'paper'  => $this->paper(),
            'store'  => $this->storeInfo(),
            'reprint' => $this->isReprint($order, request()->boolean('auto')),
        ]);
    }

    /** Data ESC/POS untuk dikirim ke printer Bluetooth lewat aplikasi HP. */
    public function escpos(Order $order, string $doc)
    {
        abort_unless(in_array($doc, ['receipt', 'kot', 'both', 'bill'], true), 404);

        $order->load(['items.modifiers', 'payments', 'table', 'creator']);

        $paper = $this->paper();
        $store = $this->storeInfo();
        $jobs  = [];

        if ($doc === 'receipt' || $doc === 'both') {
            $jobs[] = ['doc' => 'RECEIPT', 'data' => EscPos::receipt($order, $store, $paper, $this->isReprint($order, false))];
        }
        if ($doc === 'bill') {
            $jobs[] = ['doc' => 'BILL', 'data' => EscPos::receipt($order, $store, $paper, false, true)];
        }
        if ($doc === 'kot' || $doc === 'both') {
            $jobs[] = ['doc' => 'KOT', 'data' => EscPos::kot($order, $store, $paper, request()->integer('round') ?: null)];
        }

        return response()->json(['ok' => true, 'jobs' => $jobs]);
    }

    /**
     * Struk dianggap "Cetak Ulang" bila struk pesanan ini pernah dicetak sebelumnya.
     * Di browser, catatan cetak sudah dibuat sebelum halaman terbuka (auto=1), jadi batasnya 2.
     */
    private function isReprint(Order $order, bool $logAlreadyWritten): bool
    {
        $count = PrintJob::where('order_id', $order->id)
            ->where('doc_type', 'RECEIPT')
            ->whereIn('result', ['PRINTED', 'REQUESTED'])
            ->count();

        return $count >= ($logAlreadyWritten ? 2 : 1);
    }

    private function paper(): int
    {
        return Setting::get('paper_width', '58') === '80' ? 80 : 58;
    }

    private function storeInfo(): array
    {
        return [
            'name'    => Setting::get('store_name', 'OVI CAFE'),
            'address' => Setting::get('store_address', ''),
            'phone'   => Setting::get('store_phone', ''),
            'footer'  => Setting::get('receipt_footer', 'Terima kasih!'),
        ];
    }

    /** Mencatat bahwa pengguna memilih mencetak (dipanggil oleh dialog cetak). */
    public function printLog(Request $request, Order $order)
    {
        $data = $request->validate([
            'docs'   => ['required', 'array', 'min:1', 'max:2'],
            'docs.*' => [Rule::in(['RECEIPT', 'KOT', 'BILL'])],
            'result' => ['nullable', Rule::in(['REQUESTED', 'PRINTED', 'FAILED'])],
        ]);

        foreach (array_unique($data['docs']) as $doc) {
            if ($doc === 'BILL' && ($data['result'] ?? 'REQUESTED') !== 'FAILED') {
                // Tagihan sementara dicetak: tandai bill "menunggu bayar" (tampil di denah meja)
                $order->forceFill(['bill_printed_at' => now()])->save();
            }

            PrintJob::create([
                'order_id'      => $order->id,
                'doc_type'      => $doc,
                'printer_label' => null,
                'user_id'       => $request->user()->id,
                'result'        => $data['result'] ?? 'REQUESTED',
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
