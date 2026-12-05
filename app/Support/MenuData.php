<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;

/** Data menu (kategori + produk aktif + varian + topping) untuk halaman pemesanan pelanggan. */
class MenuData
{
    public static function build(): array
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

        return [
            'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'products'   => $products->map(fn ($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'description' => $p->description,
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
        ];
    }
}
