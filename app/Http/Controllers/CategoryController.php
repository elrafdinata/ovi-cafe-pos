<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:60', 'unique:categories,name'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], Msg::messages(), Msg::attributes());

        Category::create([
            'name'        => trim($data['name']),
            'sort_order'  => (int) ($data['sort_order'] ?? 0),
            'print_label' => $request->boolean('print_label'),   // Langkah 14a
        ]);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:60', Rule::unique('categories', 'name')->ignore($category->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], Msg::messages(), Msg::attributes());

        $category->update([
            'name'        => trim($data['name']),
            'sort_order'  => (int) ($data['sort_order'] ?? 0),
            'print_label' => $request->boolean('print_label'),   // Langkah 14a
        ]);

        return back()->with('success', 'Kategori disimpan.');
    }

    public function toggle(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);
        return back()->with('success', $category->is_active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.');
    }

    public function destroy(Category $category)
    {
        // Hanya produk yang MASIH TAMPIL (belum dihapus) yang menahan penghapusan kategori.
        $aktif = $category->products()->count();
        if ($aktif > 0) {
            return back()->with('error', 'Kategori masih berisi ' . $aktif . ' produk. Hapus atau pindahkan produknya dulu, atau nonaktifkan saja kategorinya.');
        }

        // Produk yang sudah "dihapus" sebenarnya hanya disembunyikan (soft delete) dan masih menempel ke kategori.
        // Riwayat pesanan tetap aman: nama & harga sudah disalin ke pesanan, dan order_items.product_id otomatis NULL.
        DB::transaction(function () use ($category) {
            $category->products()->onlyTrashed()->get()->each->forceDelete();
            $category->delete();
        });

        return back()->with('success', 'Kategori dihapus.');
    }
}
