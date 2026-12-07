<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Ingredient;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    private function messages(): array
    {
        return array_merge(Msg::messages(), [
            'numeric' => ':attribute harus berupa angka.',
            'regex'   => ':attribute hanya boleh huruf, angka, titik, atau garis miring (mis. g, ml, pcs, kg).',
        ]);
    }

    private function attributes(): array
    {
        return [
            'name'          => 'Nama bahan',
            'unit'          => 'Satuan',
            'min_stock'     => 'Stok minimum',
            'initial_stock' => 'Stok awal',
            'cost_per_unit' => 'Harga per satuan',
            'supplier_id'   => 'Supplier',
            'qty'           => 'Jumlah',
            'note'          => 'Catatan',
            'mode'          => 'Jenis koreksi',
        ];
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $ingredients = Ingredient::with('supplier')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $value = $ingredients->where('is_active', true)
            ->sum(fn ($i) => max(0, (float) $i->stock) * (float) $i->cost_per_unit);

        return view('inventory.index', [
            'ingredients' => $ingredients,
            'q'           => $q,
            'stockValue'  => $value,
            'lowCount'    => $ingredients->where('is_active', true)->filter->isLow()->count(),
            'suppliers'   => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:80', 'unique:ingredients,name'],
            'unit'          => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\/.]+$/'],
            'min_stock'     => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'initial_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'supplier_id'   => ['nullable', 'exists:suppliers,id'],
        ], $this->messages(), $this->attributes());

        DB::transaction(function () use ($data, $request, $stock) {
            $ing = Ingredient::create([
                'name'          => trim($data['name']),
                'unit'          => trim($data['unit']),
                'stock'         => 0,
                'min_stock'     => (float) ($data['min_stock'] ?? 0),
                'cost_per_unit' => (float) ($data['cost_per_unit'] ?? 0),
                'supplier_id'   => $data['supplier_id'] ?? null,
            ]);

            $initial = (float) ($data['initial_stock'] ?? 0);
            if ($initial > 0) {
                $stock->move($ing, 'ADJUST', $initial, (float) $ing->cost_per_unit, 'manual', null, 'Stok awal', $request->user()->id);
            }
        });

        return back()->with('success', 'Bahan ditambahkan.');
    }

    public function show(Ingredient $ingredient)
    {
        return view('inventory.show', [
            'ing'       => $ingredient->load('supplier'),
            'movements' => $ingredient->movements()->with('user')->limit(50)->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:80', Rule::unique('ingredients', 'name')->ignore($ingredient->id)],
            'unit'          => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\/.]+$/'],
            'min_stock'     => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'supplier_id'   => ['nullable', 'exists:suppliers,id'],
        ], $this->messages(), $this->attributes());

        $ingredient->update([
            'name'          => trim($data['name']),
            'unit'          => trim($data['unit']),
            'min_stock'     => (float) ($data['min_stock'] ?? 0),
            'cost_per_unit' => (float) ($data['cost_per_unit'] ?? 0),
            'supplier_id'   => $data['supplier_id'] ?? null,
        ]);

        return back()->with('success', 'Data bahan disimpan.');
    }

    public function toggle(Ingredient $ingredient)
    {
        $ingredient->update(['is_active' => ! $ingredient->is_active]);

        return back()->with('success', $ingredient->is_active ? 'Bahan diaktifkan.' : 'Bahan dinonaktifkan.');
    }

    public function adjust(Request $request, Ingredient $ingredient, StockService $stock)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['COUNT', 'WASTE', 'ADD'])],
            'qty'  => ['required', 'numeric', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:150'],
        ], $this->messages(), $this->attributes());

        if ($data['mode'] === 'WASTE' && trim((string) ($data['note'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Alasan wajib diisi untuk bahan terbuang/rusak.');
        }
        if ($data['mode'] !== 'COUNT' && (float) $data['qty'] <= 0) {
            return back()->withInput()->with('error', 'Jumlah harus lebih dari 0.');
        }

        try {
            $stock->adjust($ingredient, $data['mode'], (float) $data['qty'], $data['note'] ?? null, $request->user());
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log('stock.adjusted', 'Koreksi stok ' . $ingredient->name . ' (' . $data['mode'] . ') jumlah ' . $data['qty'] . ' ' . $ingredient->unit . (! empty($data['note']) ? ': ' . $data['note'] : ''), $ingredient);

        return back()->with('success', 'Stok diperbarui.');
    }
}
