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
use App\Support\BusinessDay;
use App\Support\Msg;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab  = $request->query('tab', 'active');
        $q    = trim((string) $request->query('q', ''));
        $date = $request->query('date') ?: BusinessDay::today()->toDateString();
        // Tab Hari ini/Selesai/Batal memakai hari operasional (jam batas di Pengaturan), bukan pukul 00.00.
        try {
            $day = Carbon::parse($date);
        } catch (\Throwable $e) {
            $day = BusinessDay::today();
            $date = $day->toDateString();
        }
        $window = BusinessDay::window($day, $day);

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
            $query->whereBetween('created_at', $window);
        } elseif ($tab === 'done') {
            $query->where('status', 'COMPLETED')->whereBetween('created_at', $window);
        } else {
            $query->where('status', 'CANCELLED')->whereBetween('created_at', $window);
        }

        // Langkah 8z (Pesanan): saring pembayaran (Semua / Belum dibayar / Sudah dibayar) + jumlah yang belum dibayar.
        $pay = $request->query('pay', 'all');
        if (! in_array($pay, ['all', 'unpaid', 'paid'], true)) {
            $pay = 'all';
        }
        $unpaidCount = (clone $query)->reorder()->where('payment_status', 'UNPAID')->count();
        if ($pay === 'unpaid') {
            $query->where('payment_status', 'UNPAID');
        } elseif ($pay === 'paid') {
            $query->where('payment_status', '!=', 'UNPAID');
        }

        return view('orders.index', [
            'orders'      => $query->limit(100)->get(),
            'tab'         => $tab,
            'q'           => $q,
            'date'        => $date,
            'pay'         => $pay,
            'unpaidCount' => $unpaidCount,
        ]);
    }

    public function show(Order $order, OrderWorkflow $workflow)
    {
        $order->load(['items.modifiers', 'payments', 'statusHistories.user', 'table', 'creator']);

        return view('orders.show', [
            'order'      => $order,
            'next'       => $workflow->allowedNext($order),
            'labelCount' => $this->labelCount($order),                                  // Langkah 14b: jumlah stiker pesanan ini
            'labelCats'  => \App\Models\Category::where('print_label', true)->count(), // kategori yang bertanda label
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
            . ($order->payment_status === 'REFUNDED' ? ' (sudah dibayar — uang dikembalikan)' : ''), $order);

        return back()->with('success', 'Pesanan dibatalkan.');
    }

    public function pay(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'method'   => ['required', Rule::in(['CASH', 'QRIS', 'TRANSFER'])],
            'received' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ], Msg::messages(), ['method' => 'Metode bayar', 'received' => 'Uang diterima']);

        try {
            $workflow->pay($order, $data['method'], (int) ($data['received'] ?? 0), $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::log('order.paid', 'Tandai lunas ' . $order->order_number . ' via ' . $data['method'], $order);

        // Langkah 10: kembali ke detail pesanan dengan jendela "Pembayaran berhasil" (cetak struk / pesanan baru).
        return redirect()->route('orders.show', $order)->with('success', 'Pesanan ditandai lunas.')->with('paid_ok', true);
    }

    /** Langkah 11: boleh diubah? Belum dibayar, berjalan (Dikonfirmasi/Diproses/Siap), tanpa voucher. */
    private function editProblem(Order $order): ?string
    {
        if ($order->payment_status !== 'UNPAID') {
            return 'Pesanan ini sudah dibayar, jadi tidak bisa diubah. Batalkan lalu buat pesanan baru bila perlu.';
        }
        if (! in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
            return 'Pesanan ini sudah selesai, dibatalkan, atau belum dikonfirmasi, jadi tidak bisa diubah.';
        }
        if ($order->voucher_id) {
            return 'Pesanan ini memakai voucher, jadi tidak bisa diubah. Batalkan lalu buat pesanan baru.';
        }

        return null;
    }

    /** Langkah 11: halaman ubah pesanan (jumlah, hapus item, catatan). */
    public function edit(Order $order)
    {
        if ($problem = $this->editProblem($order)) {
            return redirect()->route('orders.show', $order)->with('error', $problem);
        }

        $order->load(['items.modifiers', 'table']);

        return view('orders.edit', ['order' => $order]);
    }

    /** Langkah 11: simpan perubahan. Total dan stok dihitung ulang di server. */
    public function update(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'items'         => ['required', 'array', 'min:1', 'max:100'],
            'items.*.qty'   => ['required', 'integer', 'min:0', 'max:99'],
            'items.*.notes' => ['nullable', 'string', 'max:150'],
            'reason'        => ['nullable', 'string', 'max:150'],
            'customer_name' => ['nullable', 'string', 'max:100'],
        ], Msg::messages(), ['items.*.qty' => 'Jumlah', 'items.*.notes' => 'Catatan', 'reason' => 'Alasan', 'customer_name' => 'Nama pelanggan']);

        $changes = [];
        foreach ($data['items'] as $id => $row) {
            $changes[(int) $id] = [
                'qty'   => (int) $row['qty'],
                'notes' => $row['notes'] ?? '',
            ];
        }

        try {
            [$o, $summary] = $service->updateItems($order, $changes, $data['reason'] ?? null, $request->user(), (string) ($data['customer_name'] ?? ''));
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log('order.edited', 'Ubah pesanan ' . $o->order_number . ': ' . implode('; ', $summary) . ', total Rp ' . number_format((int) $o->total, 0, ',', '.'), $o);

        return redirect()->route('orders.show', $o)
            ->with('success', 'Pesanan diubah. Total baru Rp ' . number_format((int) $o->total, 0, ',', '.') . '. Beri tahu dapur bila ada pengurangan.');
    }

    /** Langkah 12: halaman pisah bill (pilih item/porsi yang dipindah ke bill baru). */
    public function split(Order $order)
    {
        if ($problem = $this->editProblem($order)) {
            return redirect()->route('orders.show', $order)->with('error', str_replace('diubah', 'dipisah', $problem));
        }

        $order->load(['items.modifiers', 'table']);
        if ((int) $order->items->sum('qty') < 2) {
            return redirect()->route('orders.show', $order)->with('error', 'Pesanan ini hanya berisi satu porsi, jadi tidak bisa dipisah.');
        }

        return view('orders.split', ['order' => $order]);
    }

    /** Langkah 12: simpan pisah bill. Total dan stok dihitung ulang di server. */
    public function splitStore(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'moves'   => ['required', 'array', 'min:1', 'max:100'],
            'moves.*' => ['nullable', 'integer', 'min:0', 'max:99'],
        ], Msg::messages(), ['moves.*' => 'Jumlah dipindah']);

        $moves = [];
        foreach ($data['moves'] as $id => $q) {
            $moves[(int) $id] = (int) $q;
        }

        try {
            [$o, $new, $qty] = $service->splitUnpaid($order, $moves, $request->user());
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log('order.split', 'Pisah bill ' . $o->order_number . ' → ' . $new->order_number . ': ' . $qty . ' porsi dipindah (Rp '
            . number_format((int) $o->total, 0, ',', '.') . ' dan Rp ' . number_format((int) $new->total, 0, ',', '.') . ')', $o);

        if ($request->boolean('di_panel')) {
            return redirect()->route('orders.show', $o)
                ->with('success', 'Bill dipisah. Bill baru: ' . $new->order_number . '. Keduanya belum dibayar.');
        }

        return redirect()->route('orders', ['pay' => 'unpaid'])
            ->with('success', 'Bill dipisah: ' . $o->order_number . ' (Rp ' . number_format((int) $o->total, 0, ',', '.') . ') dan '
                . $new->order_number . ' (Rp ' . number_format((int) $new->total, 0, ',', '.') . '). Keduanya belum dibayar.');
    }

    /** Halaman cetak (struk / KOT / keduanya) — ukuran mengikuti pengaturan kertas. */
    public function print(Order $order, string $doc)
    {
        abort_unless(in_array($doc, ['receipt', 'kot', 'both', 'label'], true), 404);

        $order->load(['items.modifiers', 'payments', 'table', 'creator']);

        $dari   = max(0, (int) request()->query('dari', 0));   // Langkah 8t: KOT tambahan (item baru saja)
        $labels = [];
        if ($doc === 'label') {
            $this->loadLabelRelations($order);
            $labels = EscPos::labelUnits($order, $dari);       // Langkah 14a: label stiker minuman
        }

        return view('orders.print', [
            'order'  => $order,
            'doc'    => $doc,
            'paper'  => $doc === 'label' ? $this->labelPaper() : $this->paper(),
            'store'  => $this->storeInfo(),
            'reprint' => $this->isReprint($order, request()->boolean('auto')),
            'dari'   => $dari,
            'labels' => $labels,
            'labelStyle' => $this->labelStyle(),                      // Langkah 14b
        ]);
    }

    /** Data ESC/POS untuk dikirim ke printer Bluetooth lewat aplikasi HP. */
    public function escpos(Order $order, string $doc)
    {
        abort_unless(in_array($doc, ['receipt', 'kot', 'both', 'label'], true), 404);

        $order->load(['items.modifiers', 'payments', 'table', 'creator']);

        $paper = $this->paper();
        $store = $this->storeInfo();
        $jobs  = [];

        // Langkah 14a: label stiker minuman (satu label per gelas) ke printer Label
        if ($doc === 'label') {
            $this->loadLabelRelations($order);
            $units = EscPos::labelUnits($order, max(0, (int) request()->query('dari', 0)));
            if (! $units) {
                return response()->json(['ok' => false, 'message' => 'Tidak ada minuman yang perlu label di pesanan ini. Cek centang "Cetak label" di halaman Kategori.']);
            }

            return response()->json(['ok' => true, 'jobs' => [
                ['doc' => 'LABEL', 'data' => EscPos::label($units, $store, $this->labelPaper(), $this->labelFeed(), $this->labelStyle())],
            ]]);
        }

        if ($doc === 'receipt' || $doc === 'both') {
            $jobs[] = ['doc' => 'RECEIPT', 'data' => EscPos::receipt($order, $store, $paper, $this->isReprint($order, false))];
        }
        if ($doc === 'kot' || $doc === 'both') {
            $jobs[] = ['doc' => 'KOT', 'data' => EscPos::kot($order, $store, $paper, max(0, (int) request()->query('dari', 0)))];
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

    /** Ukuran kertas stiker label (terpisah dari kertas struk). */
    private function labelPaper(): int
    {
        return Setting::get('label_paper_width', '58') === '80' ? 80 : 58;
    }

    /** Langkah 14b: jarak antar label (baris kosong) dan gaya label, dari Atur Printer. */
    private function labelFeed(): int
    {
        return max(0, min(8, (int) Setting::get('label_feed', (string) EscPos::LABEL_FEED)));
    }

    private function labelStyle(): string
    {
        return Setting::get('label_style', 'full') === 'compact' ? 'compact' : 'full';
    }

    /** Langkah 14b: berapa stiker yang akan keluar untuk pesanan ini (0 = tidak ada minuman bertanda label). */
    private function labelCount(Order $order): int
    {
        $fresh = Order::with([
            'items.modifiers',
            'items.product' => fn ($q) => $q->withTrashed(),
            'items.product.category',
            'items.product.modifierGroups.modifiers',
            'table',
            'creator',
        ])->find($order->id);

        return $fresh ? count(EscPos::labelUnits($fresh)) : 0;
    }

    /** Produk yang sudah dihapus (soft delete) tetap dibaca agar label pesanan lama tetap bisa dicetak. */
    private function loadLabelRelations(Order $order): void
    {
        $order->load(['items.product' => fn ($q) => $q->withTrashed(), 'items.product.category', 'items.product.modifierGroups.modifiers', 'creator']);
    }

    private function storeInfo(): array
    {
        return [
            'name'    => Setting::get('store_name', 'OVI CAFE'),
            'address' => Setting::get('store_address', ''),
            'phone'   => Setting::get('store_phone', ''),
            'footer'  => Setting::get('receipt_footer', 'Terima kasih!'),
            'social'  => \App\Support\Store::social(),
        ];
    }

    /** Mencatat bahwa pengguna memilih mencetak (dipanggil oleh dialog cetak). */
    public function printLog(Request $request, Order $order)
    {
        $data = $request->validate([
            'docs'   => ['required', 'array', 'min:1', 'max:2'],
            'docs.*' => [Rule::in(['RECEIPT', 'KOT', 'LABEL'])],
            'result' => ['nullable', Rule::in(['REQUESTED', 'PRINTED', 'FAILED'])],
        ]);

        foreach (array_unique($data['docs']) as $doc) {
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
