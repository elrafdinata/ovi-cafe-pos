<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q   = trim((string) $request->query('q', ''));
        $cat = $request->query('category');

        Product::clearExpiredSoldOut();

        $products = Product::with(['category', 'variants'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when($cat, fn ($query) => $query->where('category_id', $cat))
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('products.index', [
            'products'   => $products,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'q'          => $q,
            'cat'        => $cat,
        ]);
    }

    public function create()
    {
        return view('products.form', $this->formData(new Product(['is_active' => true])));
    }

    public function edit(Product $product)
    {
        $product->load(['variants', 'modifierGroups']);
        return view('products.form', $this->formData($product));
    }

    public function store(Request $request)
    {
        $this->validated($request, null);

        DB::transaction(function () use ($request) {
            $product = Product::create($this->fields($request));
            $this->handleImage($request, $product);
            $this->saveRelations($request, $product);
        });

        return redirect()->route('products')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $this->validated($request, $product->id);

        $oldPrice = (int) $product->price;

        DB::transaction(function () use ($request, $product) {
            $product->update($this->fields($request));
            $this->handleImage($request, $product);
            $this->saveRelations($request, $product);
        });

        $newPrice = (int) $product->price;
        Audit::log(
            'product.updated',
            'Ubah produk ' . $product->name . ($oldPrice !== $newPrice
                ? ' (harga Rp ' . number_format($oldPrice, 0, ',', '.') . ' → Rp ' . number_format($newPrice, 0, ',', '.') . ')'
                : ''),
            $product,
            ['old_price' => $oldPrice, 'new_price' => $newPrice]
        );

        return redirect()->route('products')->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);
        Audit::log('product.toggled', ($product->is_active ? 'Aktifkan' : 'Nonaktifkan') . ' produk ' . $product->name, $product);
        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.');
    }

    public function destroy(Product $product)
    {
        // Soft delete: riwayat pesanan tetap aman (nama & harga sudah disalin ke pesanan).
        Audit::log('product.deleted', 'Hapus produk ' . $product->name, $product);
        $product->delete();
        return redirect()->route('products')->with('success', 'Produk dihapus.');
    }

    // ------------------------------------------------------------------

    private function formData(Product $product): array
    {
        return [
            'product'    => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'groups'     => ModifierGroup::with('modifiers')->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        return $request->validate([
            'name'                  => ['required', 'string', 'max:120'],
            'category_id'           => ['required', 'exists:categories,id'],
            'sku'                   => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'description'           => ['nullable', 'string', 'max:500'],
            'price'                 => ['required', 'integer', 'min:0', 'max:100000000'],
            'image'                 => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variants'              => ['nullable', 'array', 'max:20'],
            'variants.*.name'       => ['nullable', 'string', 'max:60'],
            'variants.*.price_diff' => ['nullable', 'integer', 'min:-100000000', 'max:100000000'],
            'modifier_groups'       => ['nullable', 'array'],
            'modifier_groups.*'     => ['exists:modifier_groups,id'],
        ], Msg::messages(), Msg::attributes());
    }

    private function fields(Request $request): array
    {
        return [
            'category_id' => (int) $request->input('category_id'),
            'name'        => trim((string) $request->input('name')),
            'sku'         => $request->input('sku') ?: null,
            'description' => $request->input('description') ?: null,
            'price'       => (int) $request->input('price'),
            'is_active'   => $request->boolean('is_active'),
        ];
    }

    private function handleImage(Request $request, Product $product): void
    {
        if ($request->boolean('remove_image') && $product->image_path) {
            Storage::disk('public')->delete($product->image_path);
            $product->image_path = null;
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $product->image_path = $request->file('image')->store('products', 'public');
        }

        $product->save();
    }

    private function saveRelations(Request $request, Product $product): void
    {
        $product->variants()->delete();
        foreach (array_values($request->input('variants', [])) as $i => $v) {
            $name = trim((string) ($v['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $product->variants()->create([
                'name'       => $name,
                'price_diff' => (int) ($v['price_diff'] ?? 0),
                'sort_order' => $i + 1,
            ]);
        }

        $product->modifierGroups()->sync($request->input('modifier_groups', []));
    }
}
