<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY — semua nama & harga ini CONTOH SAJA (TBD_OWNER).
 * Ganti lewat halaman Produk setelah Owner memberi daftar menu asli.
 */
class DummyCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $kopi    = Category::create(['name' => 'Kopi',     'sort_order' => 1]);
        $nonKopi = Category::create(['name' => 'Non-Kopi', 'sort_order' => 2]);
        $makan   = Category::create(['name' => 'Makanan',  'sort_order' => 3]);

        $topping = ModifierGroup::create(['name' => 'Topping', 'is_required' => false, 'max_select' => 3]);
        Modifier::create(['modifier_group_id' => $topping->id, 'name' => 'Extra Shot', 'price' => 5000]);
        Modifier::create(['modifier_group_id' => $topping->id, 'name' => 'Boba',       'price' => 5000]);
        Modifier::create(['modifier_group_id' => $topping->id, 'name' => 'Whipped Cream', 'price' => 3000]);

        $drinks = [
            [$kopi,    'Espresso [DUMMY]',        'DUM-001', 15000],
            [$kopi,    'Americano [DUMMY]',       'DUM-002', 18000],
            [$kopi,    'Es Kopi Susu [DUMMY]',    'DUM-003', 20000],
            [$kopi,    'Cafe Latte [DUMMY]',      'DUM-004', 24000],
            [$nonKopi, 'Matcha Latte [DUMMY]',    'DUM-005', 25000],
            [$nonKopi, 'Cokelat Panas [DUMMY]',   'DUM-006', 22000],
        ];

        foreach ($drinks as [$cat, $name, $sku, $price]) {
            $p = Product::create([
                'category_id' => $cat->id, 'name' => $name, 'sku' => $sku, 'price' => $price,
            ]);
            $p->variants()->create(['name' => 'Regular', 'price_diff' => 0,    'sort_order' => 1]);
            $p->variants()->create(['name' => 'Large',   'price_diff' => 5000, 'sort_order' => 2]);
            $p->modifierGroups()->attach($topping->id);
        }

        Product::create(['category_id' => $makan->id, 'name' => 'Roti Bakar [DUMMY]',    'sku' => 'DUM-007', 'price' => 18000]);
        Product::create(['category_id' => $makan->id, 'name' => 'Kentang Goreng [DUMMY]', 'sku' => 'DUM-008', 'price' => 20000]);
    }
}
