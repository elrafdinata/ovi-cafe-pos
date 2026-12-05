<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Support\Msg;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    private function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:100'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:200'],
            'notes'   => ['nullable', 'string', 'max:200'],
        ];
    }

    private function attributes(): array
    {
        return ['name' => 'Nama supplier', 'phone' => 'Telepon', 'address' => 'Alamat', 'notes' => 'Catatan'];
    }

    public function index()
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::withCount('purchaseOrders')->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), Msg::messages(), $this->attributes());
        Supplier::create($data);

        return back()->with('success', 'Supplier ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate($this->rules(), Msg::messages(), $this->attributes());
        $supplier->update($data);

        return back()->with('success', 'Supplier disimpan.');
    }

    public function toggle(Supplier $supplier)
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('success', $supplier->is_active ? 'Supplier diaktifkan.' : 'Supplier dinonaktifkan.');
    }
}
