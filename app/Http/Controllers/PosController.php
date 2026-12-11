<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Category;
use App\Models\Order;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    public function index(Request $request)
    {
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

        // Langkah 9a: bill yang masih terbuka (sudah dikirim ke dapur, belum dibayar)
        $bills = Order::whereIn('status', ['CONFIRMED', 'PREPARING', 'READY'])
            ->whereIn('payment_status', ['UNPAID', 'PARTIAL'])
            ->with(['items.modifiers', 'payments'])
            ->orderBy('created_at')
            ->get()
            ->map(fn ($o) => [
                'id'            => $o->id,
                'number'        => $o->order_number,
                'table_id'      => $o->dining_table_id,
                'service_type'  => $o->service_type,
                'customer_name' => $o->customer_name,
                'total'         => (int) $o->total,
                'paid'          => $o->paidAmount(),
                'remaining'     => $o->remaining(),
                'billed'        => (bool) $o->bill_printed_at,
                'since'         => $o->created_at->format('H:i'),
                'minutes'       => (int) $o->created_at->diffInMinutes(now()),
                'rounds'        => (int) $o->items->max('round') ?: 1,
                'items'         => $o->items->map(fn ($i) => [
                    'name'    => $i->name_snapshot,
                    'variant' => $i->variant_snapshot,
                    'mods'    => $i->modifiers->pluck('name_snapshot')->implode(', '),
                    'notes'   => $i->notes,
                    'qty'     => (int) $i->qty,
                    'total'   => (int) $i->line_total,
                    'round'   => (int) $i->round,
                ])->values(),
            ])->values();

        $cfg = [
            'mode'       => Setting::get('pos_mode', 'quick') === 'table' ? 'table' : 'quick',
            'bills'      => $bills,
            'startBill'  => (int) $request->query('bill', 0),
            'posUrl'     => route('pos'),
            'addUrl'     => route('pos.bills.items', ['order' => '__ID__']),
            'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'products'   => $products->map(fn ($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'category_id' => $p->category_id,
                'price'       => (int) $p->price,
                'image_url'   => $p->image_url,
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
        ];

        return view('pos.index', ['cfg' => $cfg]);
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
                'round'          => 1,
            ],
        ]);
    }

    /** Langkah 9a: tambah item ke bill terbuka (ronde baru). */
    public function addItems(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'items'                  => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id'     => ['required', 'integer'],
            'items.*.variant_id'     => ['nullable', 'integer'],
            'items.*.qty'            => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes'          => ['nullable', 'string', 'max:150'],
            'items.*.modifier_ids'   => ['nullable', 'array'],
            'items.*.modifier_ids.*' => ['integer'],
        ], ['items.required' => 'Tidak ada item baru untuk dikirim.'], Msg::attributes());

        try {
            $o = $service->addItems($order, $data['items'], $request->user());
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Audit::log('order.items_added', 'Tambah pesanan ronde ' . $o->getAttribute('round') . ' ke ' . $o->order_number, $o);

        return response()->json([
            'ok'    => true,
            'order' => [
                'id'             => $o->id,
                'number'         => $o->order_number,
                'total'          => (int) $o->total,
                'payment_status' => $o->payment_status,
                'change'         => 0,
                'service_type'   => $o->service_type,
                'round'          => (int) $o->getAttribute('round'),
            ],
        ]);
    }
}
