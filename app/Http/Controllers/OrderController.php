<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Services\OrderWorkflow;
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

        return view('orders.show', [
            'order' => $order,
            'next'  => $workflow->allowedNext($order),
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

        return back()->with('success', 'Pesanan ditandai lunas.');
    }

    /** Halaman cetak (struk / KOT / keduanya) — ukuran mengikuti pengaturan kertas. */
    public function print(Order $order, string $doc)
    {
        abort_unless(in_array($doc, ['receipt', 'kot', 'both'], true), 404);

        $order->load(['items.modifiers', 'payments', 'table', 'creator']);

        return view('orders.print', [
            'order'  => $order,
            'doc'    => $doc,
            'paper'  => Setting::get('paper_width', '58') === '80' ? 80 : 58,
            'store'  => [
                'name'    => Setting::get('store_name', 'OVI CAFE'),
                'address' => Setting::get('store_address', ''),
                'phone'   => Setting::get('store_phone', ''),
                'footer'  => Setting::get('receipt_footer', 'Terima kasih!'),
            ],
        ]);
    }

    /** Mencatat bahwa pengguna memilih mencetak (dipanggil oleh dialog cetak). */
    public function printLog(Request $request, Order $order)
    {
        $data = $request->validate([
            'docs'   => ['required', 'array', 'min:1', 'max:2'],
            'docs.*' => [Rule::in(['RECEIPT', 'KOT'])],
        ]);

        foreach (array_unique($data['docs']) as $doc) {
            PrintJob::create([
                'order_id'      => $order->id,
                'doc_type'      => $doc,
                'printer_label' => null,
                'user_id'       => $request->user()->id,
                'result'        => 'REQUESTED',
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
