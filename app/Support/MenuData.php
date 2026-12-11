<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Data menu (kategori + produk aktif + varian + topping) untuk halaman pemesanan pelanggan. */
class MenuData
{
    /**
     * ID produk terlaris (maks. $limit): terjual >= 5 porsi dalam 60 hari terakhir,
     * pesanan batal tidak dihitung. Disimpan 10 menit; bila gagal -> tanpa label.
     */
    public static function bestSellerIds(int $limit = 3): array
    {
        try {
            return Cache::remember('best_seller_ids_' . $limit, 600, function () use ($limit) {
                return DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.status', '!=', 'CANCELLED')
                    ->where('orders.created_at', '>=', now()->subDays(60))
                    ->whereNotNull('order_items.product_id')
                    ->groupBy('order_items.product_id')
                    ->havingRaw('SUM(order_items.qty) >= 5')
                    ->orderByRaw('SUM(order_items.qty) DESC')
                    ->limit($limit)
                    ->pluck('order_items.product_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function build(): array
    {
        Product::clearExpiredSoldOut();
        $best = self::bestSellerIds();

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
                'best'        => in_array($p->id, $best, true),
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
        ];
    }
}
