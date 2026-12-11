<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Daftar menu OVI CAFE (dari foto menu cetak Owner, 11 Des 2026).
 * AMAN DIULANG: kategori dicari berdasarkan nama, produk dicari berdasarkan (kategori + nama);
 * bila sudah ada, hanya harganya yang diperbarui dan produk diaktifkan. Tidak ada yang dihapus.
 *
 * Jalankan:  php artisan db:seed --class=MenuOviSeeder --force
 */
class MenuOviSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan kategori mengikuti urutan di menu cetak. Harga dalam rupiah penuh.
        $menu = [
            'Makanan' => [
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
            'Snack' => [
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
            'Roti Panggang' => [
                ['Goguma Toast', 25000],
                ['French Toast Cheese', 20000],
                ['French Toast Cheese Coklat', 25000],
                ['French Toast', 18000],
            ],
            'Seleraku' => [
                ['Mie Instan Goreng', 10000],
                ['Mie Instan Rebus', 10000],
                ['Mie Instan Goreng Telur', 15000],
                ['Mie Instan Rebus Telur', 15000],
                ['Mie Instan + Nasi', 15000],
                ['Mie Instan + Telur + Nasi', 20000],
            ],
            'Dimsum' => [
                ['Dimsum Ori', 20000],
                ['Dimsum Mentai Chilli', 28000],
                ['Dimsum Cheese', 23000],
                ['Dimsum Chili Oil', 23000],
            ],
            'Menyala' => [
                ['Mie Banglades', 15000],
                ['Mie Jeleger', 20000],
            ],
            'Coffee' => [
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
            'Non Coffee' => [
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
            'Fresh Drinks' => [
                ['Lemon Tea', 20000],
                ['Leychee Tea', 20000],
                ['Strawberry Juice', 25000],
                ['Ice Tea', 10000],
            ],
            'Cheese Drink' => [
                ['Matcha Cheese', 25000],
                ['Red Cheese', 20000],
                ['Choco Cheese', 20000],
            ],
            // "Frappe" di menu cetak tidak punya harga, jadi TIDAK dimasukkan. Tambahkan lewat halaman Produk.
            'Signature' => [
                ['Matcha Frappe', 25000],
                ['Caramel Mattiatto', 30000],
            ],
            'Fresh' => [
                ['Air Mineral', 5000],
                ['Soda Gembira', 20000],
                ['Fruit Soda', 15000],
            ],
        ];

        $order = 0;
        foreach ($menu as $categoryName => $items) {
            $order++;
            $category = Category::firstOrCreate(
                ['name' => $categoryName],
                ['sort_order' => $order, 'is_active' => true]
            );

            foreach ($items as [$name, $price]) {
                Product::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    ['price' => $price, 'is_active' => true]
                );
            }
        }
    }
}
