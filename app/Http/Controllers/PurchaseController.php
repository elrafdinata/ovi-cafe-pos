<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'ORDERED');
        if (! in_array($status, ['ORDERED', 'RECEIVED', 'CANCELLED', 'ALL', 'DEBT'], true)) {
            $status = 'ORDERED';
        }

        $query = PurchaseOrder::with('supplier')->latest('id');

        if ($status === 'DEBT') {
            $query->where('status', '!=', 'CANCELLED')->whereColumn('paid_amount', '<', 'total');
        } elseif ($status !== 'ALL') {
            $query->where('status', $status);
        }

        $orders = $query->limit(100)->get();

        $debt = PurchaseOrder::where('status', '!=', 'CANCELLED')
            ->get()->sum(fn ($p) => $p->remaining());

        return view('purchases.index', ['orders' => $orders, 'status' => $status, 'debt' => $debt]);
    }

    public function create()
    {
        $ingredients = Ingredient::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit']);

        return view('purchases.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'cfg'       => [
                'ingredients' => $ingredients,
                'rows'        => array_values(old('items', [['ingredient_id' => '', 'qty' => '', 'line_total' => '']])),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id'           => ['required', 'exists:suppliers,id'],
            'notes'                 => ['nullable', 'string', 'max:200'],
            'items'                 => ['required', 'array', 'min:1', 'max:50'],
            'items.*.ingredient_id' => ['required', 'exists:ingredients,id'],
            'items.*.qty'           => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.line_total'    => ['required', 'integer', 'min:0', 'max:1000000000'],
        ], array_merge(Msg::messages(), [
            'numeric'                     => ':attribute harus berupa angka.',
            'gt'                          => ':attribute harus lebih dari 0.',
            'items.required'              => 'Isi minimal satu bahan.',
            'items.*.ingredient_id.required' => 'Pilih bahan pada setiap baris.',
        ]), [
            'supplier_id'        => 'Supplier',
            'items.*.qty'        => 'Jumlah',
            'items.*.line_total' => 'Harga total',
            'items.*.ingredient_id' => 'Bahan',
        ]);

        $po = DB::transaction(function () use ($data, $request) {
            $po = PurchaseOrder::create([
                'po_number'   => 'TMP-' . Str::uuid(),
                'supplier_id' => $data['supplier_id'],
                'status'      => 'ORDERED',
                'total'       => 0,
                'notes'       => $data['notes'] ?? null,
                'ordered_at'  => now(),
                'created_by'  => $request->user()->id,
            ]);

            $total = 0;
            foreach ($data['items'] as $row) {
                $po->items()->create([
                    'ingredient_id' => (int) $row['ingredient_id'],
                    'qty'           => round((float) $row['qty'], 3),
                    'line_total'    => (int) $row['line_total'],
                ]);
                $total += (int) $row['line_total'];
            }

            $po->update([
                'po_number' => 'PO-' . now()->format('ymd') . '-' . str_pad((string) $po->id, 4, '0', STR_PAD_LEFT),
                'total'     => $total,
            ]);

            return $po;
        });

        return redirect()->route('purchases.show', $po)->with('success', 'Pembelian dicatat.');
    }

    public function show(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.ingredient', 'payments', 'creator']);

        return view('purchases.show', ['po' => $purchase]);
    }

    public function receive(Request $request, PurchaseOrder $purchase, StockService $stock)
    {
        $request->validate([
            'received'         => ['required', 'array'],
            'received.*.qty'   => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'received.*.total' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ], array_merge(Msg::messages(), ['numeric' => 'Jumlah harus berupa angka.']),
           ['received.*.qty' => 'Jumlah diterima', 'received.*.total' => 'Harga total']);

        try {
            $stock->receivePurchase($purchase, $request->input('received', []), $request->user());
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log('purchase.received', 'Terima barang ' . $purchase->po_number, $purchase);

        return back()->with('success', 'Barang diterima. Stok dan harga rata-rata bahan sudah diperbarui.');
    }

    public function cancel(PurchaseOrder $purchase)
    {
        if ($purchase->status !== 'ORDERED') {
            return back()->with('error', 'Hanya pembelian berstatus "Dipesan" yang bisa dibatalkan.');
        }
        if ((int) $purchase->paid_amount > 0) {
            return back()->with('error', 'Pembelian ini sudah ada pembayaran, jadi tidak bisa dibatalkan.');
        }

        $purchase->update(['status' => 'CANCELLED']);
        Audit::log('purchase.cancelled', 'Batalkan pembelian ' . $purchase->po_number, $purchase);

        return back()->with('success', 'Pembelian dibatalkan.');
    }

    public function pay(Request $request, PurchaseOrder $purchase)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'method' => ['required', Rule::in(['CASH', 'TRANSFER'])],
            'note'   => ['nullable', 'string', 'max:150'],
        ], Msg::messages(), ['amount' => 'Jumlah bayar', 'method' => 'Metode', 'note' => 'Catatan']);

        if ($purchase->status === 'CANCELLED') {
            return back()->with('error', 'Pembelian sudah dibatalkan.');
        }

        try {
            DB::transaction(function () use ($purchase, $data, $request) {
                $po = PurchaseOrder::lockForUpdate()->findOrFail($purchase->id);

                if ((int) $data['amount'] > $po->remaining()) {
                    throw new OrderException('Jumlah bayar melebihi sisa utang (Rp ' . number_format($po->remaining(), 0, ',', '.') . ').');
                }

                PurchasePayment::create([
                    'purchase_order_id' => $po->id,
                    'amount'            => (int) $data['amount'],
                    'method'            => $data['method'],
                    'note'              => $data['note'] ?? null,
                    'user_id'           => $request->user()->id,
                ]);

                $po->paid_amount = (int) $po->paid_amount + (int) $data['amount'];
                $po->save();
            });
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log('purchase.paid', 'Bayar supplier ' . $purchase->po_number . ' Rp ' . number_format((int) $data['amount'], 0, ',', '.'), $purchase);

        return back()->with('success', 'Pembayaran dicatat.');
    }
}
