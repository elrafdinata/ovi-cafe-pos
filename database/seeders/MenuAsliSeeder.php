<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog menu OVI CAFE = SAMA PERSIS dengan database ASLI di server (backup ovi-backup-20261212-154225.sql,
 * 12 Des 2026): 12 kategori (nama HURUF BESAR, urutan, tanda cetak label) dan 70 produk aktif beserta harganya.
 *
 * AMAN DIULANG dan AMAN di server: kategori dicari berdasarkan nama (huruf besar/kecil diabaikan) lalu disamakan
 * (nama, urutan, aktif, cetak label); produk dicari berdasarkan (kategori + nama), produk yang terhapus-lunak dipulihkan,
 * harga disamakan. Di server TIDAK ada yang dihapus.
 *
 * Khusus database LAPTOP (APP_ENV=local): data contoh bawaan proyek (produk bertanda [DUMMY], kategori Kopi/Non-Kopi)
 * dan produk lain yang TIDAK ada di daftar asli disembunyikan (soft delete / nonaktif) agar isi laptop sama dengan server.
 *
 * Jalankan:  php artisan db:seed --class=MenuAsliSeeder --force
 */
class MenuAsliSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, urutan, cetak label]
        $categories = [
            ['NON COFFEE', 2, 1],
            ['MAKANAN', 1, 0],
            ['SNACK', 2, 0],
            ['ROTI PANGGANG', 3, 0],
            ['SELERAKU', 4, 0],
            ['DIMSUM', 5, 0],
            ['MENYALA', 6, 0],
            ['COFFEE', 1, 1],
            ['FRESH DRINKS', 9, 1],
            ['CHEESE DRINK', 10, 1],
            ['SIGNATURE', 11, 1],
            ['FRESH', 12, 1],
        ];

        // kategori => [[nama produk, harga], ...]
        $menu = [
            'NON COFFEE' => [
                ['Milo Crunchy', 25000],
                ['Thai Tea Cocoa', 20000],
                ['Taro', 15000],
                ['Thai Tea', 15000],
                ['Matcha', 20000],
                ['Choco Creamy', 15000],
                ['Red Velvet', 15000],
                ['Choco Silverqueen', 15000],
                ['Choco Oreo', 20000],
            ],
            'MAKANAN' => [
                ['Ovi Favorite Meal', 18000],
                ['Nasi Goreng', 20000],
                ['Nasgor Spesial Chicken Beef', 35000],
                ['Teriyaki Ayam Suir', 25000],
                ['Ayam Suir Mentai', 35000],
                ['Rice Bowl Teriyaki Mentai', 35000],
                ['Rice Bowl Ayam Teriyaki', 25000],
                ['Rice Bowl Sambal Matah', 30000],
                ['Chicken Katsu Mentai', 35000],
                ['Chicken Katsu Matah', 30000],
                ['Chicken Katsu', 25000],
                ['Sate Taichan', 30000],
            ],
            'SNACK' => [
                ['Ovi Spicy Bites', 20000],
                ['Ovi Cheesy Crunch', 20000],
                ['Pangsit Goreng', 17000],
                ['Mix Fletter', 35000],
                ['Chicken Nugget Victory', 17000],
                ['Basreng', 15000],
                ['Rujak Cireng', 17000],
                ['Siomay Goreng', 20000],
                ['Kentang Goreng', 15000],
                ['Bapau Mini Pao', 15000],
                ['Otak-Otak Singapura', 20000],
                ['Otak-Otak Goreng', 15000],
            ],
            'ROTI PANGGANG' => [
                ['Goguma Toast', 25000],
                ['French Toast Cheese', 20000],
                ['French Toast Cheese Coklat', 25000],
                ['French Toast', 18000],
            ],
            'SELERAKU' => [
                ['Mie Instan Goreng', 10000],
                ['Mie Instan Rebus', 10000],
                ['Mie Instan Goreng Telur', 15000],
                ['Mie Instan Rebus Telur', 15000],
                ['Mie Instan + Nasi', 15000],
                ['Mie Instan + Telur + Nasi', 20000],
            ],
            'DIMSUM' => [
                ['Dimsum Ori', 20000],
                ['Dimsum Mentai Chilli', 28000],
                ['Dimsum Cheese', 23000],
                ['Dimsum Chili Oil', 23000],
            ],
            'MENYALA' => [
                ['Mie Banglades', 15000],
                ['Mie Jeleger', 20000],
            ],
            'COFFEE' => [
                ['Mocha Brown Sugar', 25000],
                ['Iced Mocha', 25000],
                ['Brown Sugar', 15000],
                ['Tiramisu Latte', 20000],
                ['Caramel Machiatto', 25000],
                ['Kopi Gula Aren', 18000],
                ['Kopi Susu', 15000],
                ['Espresso/Hot', 15000],
                ['Americano/Hot', 15000],
            ],
            'FRESH DRINKS' => [
                ['Lemon Tea', 20000],
                ['Leychee Tea', 20000],
                ['Strawberry Juice', 25000],
                ['Ice Tea', 10000],
            ],
            'CHEESE DRINK' => [
                ['Matcha Cheese', 25000],
                ['Red Cheese', 20000],
                ['Choco Cheese', 20000],
            ],
            'SIGNATURE' => [
                ['Matcha Frappe', 25000],
                ['Caramel Mattiatto', 30000],
            ],
            'FRESH' => [
                ['Air Mineral', 5000],
                ['Soda Gembira', 20000],
                ['Fruit Soda', 15000],
            ],
        ];

        $hasLabel = Schema::hasColumn('categories', 'print_label');
        $keepProductIds = [];
        $keepCategoryIds = [];
        $made = ['kategori' => 0, 'produk' => 0, 'dipulihkan' => 0];
        $hidden = [];

        DB::transaction(function () use ($categories, $menu, $hasLabel, &$keepProductIds, &$keepCategoryIds, &$made, &$hidden) {
            $catId = [];

            foreach ($categories as [$name, $order, $label]) {
                $cat = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->orderBy('id')->first();
                $fields = ['name' => $name, 'sort_order' => $order, 'is_active' => true];
                if ($hasLabel) {
                    $fields['print_label'] = (bool) $label;
                }
                if ($cat) {
                    $cat->update($fields);
                } else {
                    $cat = Category::create($fields);
                    $made['kategori']++;
                }
                $catId[$name] = $cat->id;
                $keepCategoryIds[] = $cat->id;
            }

            foreach ($menu as $catName => $items) {
                foreach ($items as [$pName, $price]) {
                    $p = Product::withTrashed()
                        ->where('category_id', $catId[$catName])
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($pName)])
                        ->orderBy('id')->first();

                    if ($p) {
                        if ($p->trashed()) {
                            $p->restore();
                            $made['dipulihkan']++;
                        }
                        $p->update(['name' => $pName, 'price' => $price, 'is_active' => true]);
                    } else {
                        $p = Product::create([
                            'category_id' => $catId[$catName], 'name' => $pName, 'price' => $price, 'is_active' => true,
                        ]);
                        $made['produk']++;
                    }
                    $keepProductIds[] = $p->id;
                }
            }

            // Hanya di laptop: samakan isi dengan server.
            if (app()->environment('local')) {
                foreach (Product::whereNotIn('id', $keepProductIds)->get() as $extra) {
                    $hidden[] = $extra->name;
                    $extra->delete();   // soft delete
                }
                Category::whereNotIn('id', $keepCategoryIds)->update(['is_active' => false]);
            }
        });

        $this->command?->info(sprintf(
            'Selesai: %d kategori baru, %d produk baru, %d produk dipulihkan. Total sama dengan database asli: %d kategori, %d produk.',
            $made['kategori'], $made['produk'], $made['dipulihkan'], count($keepCategoryIds), count($keepProductIds)
        ));
        if ($hidden) {
            $this->command?->warn('Disembunyikan (tidak ada di database asli, hanya di laptop): ' . implode(', ', $hidden));
        }
    }
}
