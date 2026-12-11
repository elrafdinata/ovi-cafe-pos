<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Order;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use App\Support\Audit;
use App\Support\Label;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    public function index(Request $request)
    {
        // Langkah 8r: kasir baru bisa dipakai bila ada shift yang terbuka.
        if (! CashShift::where('status', 'OPEN')->exists()) {
            return view('pos.need-shift', ['canOpen' => $request->user()->can_do('cash_shift.open')]);
        }

        Product::clearExpiredSoldOut();

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::where('is_active', true)
            ->whereIn('category_id', $categories->pluck('id'))
            ->with([
                'variants',
                'modifierGroups.modifiers' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();

        $cfg = [
            'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'products'   => $products->map(fn ($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'category_id' => $p->category_id,
                'price'       => (int) $p->price,
                'image_url'   => $p->image_url,
                'sold_out'    => (bool) $p->is_sold_out,
                'variants'    => $p->variants->map(fn ($v) => [
                    'id' => $v->id, 'name' => $v->name, 'price_diff' => (int) $v->price_diff,
                ])->values(),
                'groups'      => $p->modifierGroups
                    ->filter(fn ($g) => $g->modifiers->isNotEmpty())
                    ->map(fn ($g) => [
                        'id'        => $g->id,
                        'name'      => $g->name,
                        'required'  => (bool) $g->is_required,
                        'max'       => (int) $g->max_select,
                        'modifiers' => $g->modifiers->map(fn ($m) => [
                            'id' => $m->id, 'name' => $m->name, 'price' => (int) $m->price,
                        ])->values(),
                    ])->values(),
            ])->values(),
            'tables'      => DiningTable::where('is_active', true)->orderBy('id')
                                ->get(['id', 'label', 'status'])->values(),
            'tax'         => (float) Setting::get('tax_percent', 0),
            'service'     => (float) Setting::get('service_percent', 0),
            'qrisNote'    => (string) Setting::get('qris_note', ''),
            'transferNote'=> (string) Setting::get('transfer_note', ''),
            'canDiscount' => $request->user()->can_do('pos.discount'),
            'storeUrl'    => route('pos.orders.store'),
            'ordersUrl'   => route('orders'),
            'voucherUrl'  => route('pos.voucher'),
            'unpaidUrl'   => route('pos.unpaid'),
            'soldResetAt' => \App\Support\BusinessDay::startLabel(),
            'soldUrl'     => url('/app/pos/products') . '/__ID__/sold-out',
            'appendUrl'   => url('/app/pos/orders') . '/__ID__/append',
            'unpaid'      => $this->unpaidList(),
        ];

        return view('pos.index', ['cfg' => $cfg]);
    }

    /** Langkah 8t: daftar pesanan belum dibayar yang masih berjalan (untuk tombol "Belum dibayar" di Kasir). */
    private function unpaidList(): array
    {
        return Order::with('table')->withCount('items')
            ->where('payment_status', 'UNPAID')
            ->whereIn('status', ['CONFIRMED', 'PREPARING', 'READY'])
            ->latest()->limit(50)->get()
            ->map(fn ($o) => [
                'id'       => $o->id,
                'number'   => $o->order_number,
                'where'    => trim(($o->table ? 'Meja ' . $o->table->label : Label::service($o->service_type))
                                . ($o->customer_name ? ' · ' . $o->customer_name : '')),
                'items'    => (int) $o->items_count,
                'status'   => Label::status($o->status),
                'time'     => $o->created_at->format('H:i'),
                'total'    => (int) $o->total,
                'subtotal' => (int) $o->subtotal,
                'discount' => (int) $o->discount,
                'can_add'  => ! $o->voucher_id,
                'can_merge'=> ! $o->voucher_id,
                'voucher'  => (bool) $o->voucher_id,
                'detail'   => route('orders.show', $o),
            ])->values()->all();
    }

    public function unpaid()
    {
        return response()->json(['ok' => true, 'orders' => $this->unpaidList()]);
    }

    /** Langkah 8u: tandai produk Habis / tersedia lagi (nilai dikirim eksplisit, bukan membalik). */
    public function soldOut(Request $request, Product $product)
    {
        $data = $request->validate(['sold_out' => ['required', 'boolean']]);
        $product->update([
            'is_sold_out' => (bool) $data['sold_out'],
            'sold_out_at' => $data['sold_out'] ? now() : null,
        ]);
        Audit::log('product.sold_out', ($product->is_sold_out ? 'Tandai habis: ' : 'Tersedia lagi: ') . $product->name, $product);

        return response()->json(['ok' => true, 'sold_out' => (bool) $product->is_sold_out]);
    }

    /** Langkah 8z: satukan 2 pesanan belum dibayar atau lebih menjadi satu (tujuan = yang paling lama). */
    public function merge(Request $request, OrderService $service)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:2', 'max:10'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'ids.required' => 'Pilih minimal 2 pesanan untuk disatukan.',
            'ids.min'      => 'Pilih minimal 2 pesanan untuk disatukan.',
            'ids.max'      => 'Maksimal 10 pesanan sekali satukan.',
            'ids.*.distinct' => 'Ada pesanan yang terpilih dua kali.',
        ]);

        try {
            [$o, $qty, $sources] = $service->mergeUnpaid($data['ids'], $request->user());
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Audit::log(
            'order.merged',
            'Satukan pesanan ' . implode(', ', $sources) . ' ke ' . $o->order_number . ': ' . $qty . ' porsi, total Rp ' . number_format((int) $o->total, 0, ',', '.'),
            $o,
            ['from' => $sources]
        );

        return response()->json([
            'ok'     => true,
            'order'  => [
                'id'      => $o->id,
                'number'  => $o->order_number,
                'total'   => (int) $o->total,
                'merged'  => $sources,
                'qty'     => $qty,
            ],
            'orders' => $this->unpaidList(),
        ]);
    }

    /** Langkah 8t: tambah item ke pesanan yang belum dibayar. */
    public function append(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'items'                  => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id'     => ['required', 'integer'],
            'items.*.variant_id'     => ['nullable', 'integer'],
            'items.*.qty'            => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes'          => ['nullable', 'string', 'max:150'],
            'items.*.modifier_ids'   => ['nullable', 'array'],
            'items.*.modifier_ids.*' => ['integer'],
        ], array_merge(Msg::messages(), ['items.required' => 'Keranjang masih kosong.']), Msg::attributes());

        try {
            [$o, $firstNew, $qty] = $service->appendFromPos($order, $data['items'], $request->user());
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Audit::log('order.appended', 'Tambah pesanan ' . $o->order_number . ': +' . $qty . ' porsi, total Rp ' . number_format((int) $o->total, 0, ',', '.'), $o);

        return response()->json([
            'ok'    => true,
            'order' => [
                'id'             => $o->id,
                'number'         => $o->order_number,
                'total'          => (int) $o->total,
                'payment_status' => $o->payment_status,
                'change'         => 0,
                'appended'       => true,
                'first_new_item' => $firstNew,
                'added_qty'      => $qty,
            ],
        ]);
    }

    public function store(Request $request, OrderService $service)
    {
        $messages = array_merge(Msg::messages(), [
            'items.required' => 'Keranjang masih kosong.',
        ]);

        $data = $request->validate([
            'service_type'            => ['required', Rule::in(['DINE_IN', 'TAKEAWAY', 'DELIVERY'])],
            'dining_table_id'         => ['nullable', 'integer', 'exists:dining_tables,id'],
            'customer_name'           => ['nullable', 'string', 'max:100'],
            'customer_phone'          => ['nullable', 'string', 'max:30'],
            'delivery_address'        => ['nullable', 'string', 'max:300'],
            'notes'                   => ['nullable', 'string', 'max:300'],
            'discount'                => ['nullable', 'array'],
            'discount.type'           => ['nullable', Rule::in(['NOMINAL', 'PERCENT'])],
            'discount.value'          => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'items'                   => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id'      => ['required', 'integer'],
            'items.*.variant_id'      => ['nullable', 'integer'],
            'items.*.qty'             => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes'           => ['nullable', 'string', 'max:150'],
            'items.*.modifier_ids'    => ['nullable', 'array'],
            'items.*.modifier_ids.*'  => ['integer'],
            'payment'                 => ['required', 'array'],
            'payment.method'          => ['required', Rule::in(['CASH', 'QRIS', 'TRANSFER', 'LATER'])],
            'payment.received'        => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'voucher_code'            => ['nullable', 'string', 'max:40'],
        ], $messages, Msg::attributes());

        try {
            $order = $service->createFromPos($data, $request->user());
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok'    => true,
            'order' => [
                'id'             => $order->id,
                'number'         => $order->order_number,
                'total'          => (int) $order->total,
                'payment_status' => $order->payment_status,
                'change'         => (int) $order->change_amount,
                'service_type'   => $order->service_type,
            ],
        ]);
    }
}
