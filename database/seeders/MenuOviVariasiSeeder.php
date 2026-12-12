<?php

namespace Database\Seeders;

use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Langkah 17: Varian ukuran, pilihan Panas/Dingin, dan topping untuk menu OVI CAFE.
 *
 * - Varian minuman: "Reguler" (harga = harga di daftar menu) dan "Large" (+Rp5.000).
 * - Grup "Suhu" (WAJIB pilih satu): Dingin / Panas, untuk minuman yang cocok disajikan keduanya.
 * - Grup topping/tambahan (opsional) per jenis menu. Harga tambahan adalah USULAN; ubah di menu Topping.
 * - Grup "Catatan" (Pedas / Sedang / Tidak Pedas) yang SUDAH dibuat Owner di database asli dipakai ulang
 *   (tidak dibuat ganda, pengaturan Owner tidak diubah) dan dipasang ke menu lain yang bisa diatur pedasnya.
 *
 * AMAN DIULANG: grup dan pilihan dicari berdasarkan nama (bila ada, hanya harganya diperbarui);
 * varian hanya dibuat untuk produk yang BELUM punya varian (varian buatan Owner tidak disentuh);
 * grup ditautkan tanpa melepas tautan lama. Tidak ada yang dihapus.
 *
 * Jalankan:  php artisan db:seed --class=MenuOviVariasiSeeder --force
 */
class MenuOviVariasiSeeder extends Seeder
{
    private const LARGE_EXTRA = 5000;

    public function run(): void
    {
        // ------------------------------------------------------------------
        // 1. Definisi grup. [nama => [wajib, maks pilih, [[pilihan, harga], ...]]]
        // ------------------------------------------------------------------
        $groups = [
            'Suhu' => [true, 1, [['Dingin', 0], ['Panas', 0]]],

            'Topping Kopi' => [false, 3, [
                ['Extra Shot', 5000], ['Susu Extra', 3000], ['Whipped Cream', 3000],
                ['Boba', 5000], ['Cream Cheese', 5000],
            ]],
            'Tambahan Kopi Hitam' => [false, 2, [['Extra Shot', 5000], ['Susu Extra', 3000]]],
            'Topping Minuman' => [false, 3, [
                ['Boba', 5000], ['Grass Jelly', 5000], ['Whipped Cream', 3000],
                ['Oreo Crumble', 3000], ['Cream Cheese', 5000],
            ]],
            'Topping Cheese Drink' => [false, 3, [
                ['Boba', 5000], ['Grass Jelly', 5000], ['Oreo Crumble', 3000], ['Extra Cheese Foam', 5000],
            ]],
            'Topping Segar' => [false, 2, [['Boba', 5000], ['Grass Jelly', 5000], ['Lychee Jelly', 5000]]],

            'Tambahan Nasi dan Lauk' => [false, 4, [
                ['Nasi Putih', 5000], ['Telur Ceplok', 5000], ['Sambal Extra', 2000], ['Saus Mentai Extra', 5000],
            ]],
            'Tambahan Sate' => [false, 2, [['Nasi Putih', 5000], ['Sambal Extra', 2000]]],
            'Saus Snack' => [false, 2, [
                ['Saus Keju', 5000], ['Saus Mentai', 5000], ['Mayones', 2000], ['Saus Sambal', 2000],
            ]],
            'Topping Roti' => [false, 3, [
                ['Keju', 5000], ['Coklat', 4000], ['Susu Kental Manis', 3000], ['Selai Strawberry', 3000],
            ]],
            'Tambahan Mie' => [false, 4, [
                ['Telur Ceplok', 5000], ['Keju', 4000], ['Sosis', 4000], ['Bakso', 5000], ['Nasi Putih', 5000],
            ]],
            'Saus Dimsum' => [false, 2, [
                ['Chili Oil', 3000], ['Saus Mentai', 5000], ['Saus Keju', 5000], ['Mayones', 2000],
            ]],
        ];

        // ------------------------------------------------------------------
        // 2. Produk. Nama harus SAMA dengan MenuOviSeeder.
        //    [nama produk => [punya varian ukuran?, [grup yang dipasang]]]
        // ------------------------------------------------------------------
        $both = ['Suhu'];   // minuman yang enak panas maupun dingin

        $plan = [];
        $add = function (array $names, bool $size, array $grp) use (&$plan) {
            foreach ($names as $n) {
                $plan[$n] = [$size, $grp];
            }
        };

        // Coffee
        $add(['Mocha Brown Sugar', 'Brown Sugar', 'Tiramisu Latte', 'Caramel Machiatto', 'Kopi Gula Aren', 'Kopi Susu'],
            true, array_merge($both, ['Topping Kopi']));
        $add(['Iced Mocha'], true, ['Topping Kopi']);                                  // khusus dingin
        $add(['Americano/Hot'], true, array_merge($both, ['Tambahan Kopi Hitam']));
        $add(['Espresso/Hot'], false, array_merge($both, ['Tambahan Kopi Hitam']));    // espresso tanpa Large

        // Non Coffee
        $add(['Taro', 'Thai Tea', 'Matcha', 'Choco Creamy', 'Red Velvet', 'Choco Silverqueen'],
            true, array_merge($both, ['Topping Minuman']));
        $add(['Milo Crunchy', 'Thai Tea Cocoa', 'Choco Oreo'], true, ['Topping Minuman']); // khusus dingin

        // Fresh Drinks
        $add(['Lemon Tea'], true, array_merge($both, ['Topping Segar']));
        $add(['Leychee Tea', 'Strawberry Juice'], true, ['Topping Segar']);
        $add(['Ice Tea'], true, []);

        // Cheese Drink, Signature, Fresh
        $add(['Matcha Cheese', 'Red Cheese', 'Choco Cheese'], true, ['Topping Cheese Drink']);
        $add(['Matcha Frappe', 'Caramel Mattiatto'], true, ['Topping Minuman']);
        $add(['Soda Gembira', 'Fruit Soda'], true, ['Topping Segar']);
        // Air Mineral: tanpa varian dan tanpa pilihan.

        // Makanan
        $add(['Ovi Favorite Meal', 'Nasi Goreng', 'Nasgor Spesial Chicken Beef', 'Teriyaki Ayam Suir', 'Ayam Suir Mentai',
            'Rice Bowl Teriyaki Mentai', 'Rice Bowl Ayam Teriyaki', 'Rice Bowl Sambal Matah',
            'Chicken Katsu Mentai', 'Chicken Katsu Matah', 'Chicken Katsu'], false, ['Tambahan Nasi dan Lauk']);
        $add(['Sate Taichan'], false, ['Tambahan Sate']);

        // Tingkat pedas (grup "Catatan" milik Owner) untuk menu yang memang bisa diatur pedasnya.
        $pedas = ['Nasi Goreng', 'Nasgor Spesial Chicken Beef', 'Rice Bowl Sambal Matah', 'Chicken Katsu Matah', 'Sate Taichan',
            'Ovi Spicy Bites', 'Rujak Cireng', 'Basreng',
            'Mie Instan Goreng', 'Mie Instan Rebus', 'Mie Instan Goreng Telur', 'Mie Instan Rebus Telur',
            'Mie Instan + Nasi', 'Mie Instan + Telur + Nasi', 'Mie Banglades', 'Mie Jeleger',
            'Dimsum Mentai Chilli', 'Dimsum Chili Oil'];

        // Snack
        $add(['Ovi Spicy Bites', 'Ovi Cheesy Crunch', 'Pangsit Goreng', 'Mix Fletter', 'Chicken Nugget Victory', 'Basreng',
            'Rujak Cireng', 'Siomay Goreng', 'Kentang Goreng', 'Bapau Mini Pao', 'Otak-Otak Singapura', 'Otak-Otak Goreng'],
            false, ['Saus Snack']);

        // Roti Panggang, Seleraku, Menyala, Dimsum
        $add(['Goguma Toast', 'French Toast Cheese', 'French Toast Cheese Coklat', 'French Toast'], false, ['Topping Roti']);
        $add(['Mie Instan Goreng', 'Mie Instan Rebus', 'Mie Instan Goreng Telur', 'Mie Instan Rebus Telur',
            'Mie Instan + Nasi', 'Mie Instan + Telur + Nasi', 'Mie Banglades', 'Mie Jeleger'], false, ['Tambahan Mie']);
        $add(['Dimsum Ori', 'Dimsum Mentai Chilli', 'Dimsum Cheese', 'Dimsum Chili Oil'], false, ['Saus Dimsum']);

        foreach ($pedas as $n) {
            if (! isset($plan[$n])) {
                throw new \LogicException("Produk pedas belum ada di rencana: $n");
            }
            $plan[$n][1][] = 'Catatan';
        }

        // ------------------------------------------------------------------
        // 3. Tulis ke database (satu transaksi)
        // ------------------------------------------------------------------
        $missing = [];
        $stat = ['grup' => 0, 'pilihan' => 0, 'varian' => 0, 'tautan' => 0, 'produk' => 0, 'dilewati' => 0];

        DB::transaction(function () use ($groups, $plan, &$missing, &$stat) {
            $ids = [];

            // Grup "Catatan" milik Owner: dicari dulu; bila ada, dibiarkan apa adanya (hanya pilihan yang
            // belum ada yang ditambahkan, tanpa mengubah harga/status pilihan lama). Bila belum ada (mis. database laptop),
            // dibuat: tidak wajib, maksimal 1 pilihan.
            $catatan = ModifierGroup::firstOrCreate(['name' => 'Catatan'], ['is_required' => false, 'max_select' => 1]);
            foreach (['Pedas', 'Sedang', 'Tidak Pedas'] as $lv) {
                Modifier::firstOrCreate(
                    ['modifier_group_id' => $catatan->id, 'name' => $lv],
                    ['price' => 0, 'is_active' => true]
                );
            }
            $ids['Catatan'] = $catatan->id;
            $stat['grup']++;

            foreach ($groups as $name => [$required, $max, $items]) {
                $g = ModifierGroup::updateOrCreate(
                    ['name' => $name],
                    ['is_required' => $required, 'max_select' => $max]
                );
                $ids[$name] = $g->id;
                $stat['grup']++;
                foreach ($items as [$mName, $price]) {
                    Modifier::updateOrCreate(
                        ['modifier_group_id' => $g->id, 'name' => $mName],
                        ['price' => $price, 'is_active' => true]
                    );
                    $stat['pilihan']++;
                }
            }

            foreach ($plan as $pName => [$size, $grp]) {
                $p = Product::where('name', $pName)->first();
                if (! $p) {
                    $missing[] = $pName;
                    continue;
                }
                $stat['produk']++;

                if ($size) {
                    if ($p->variants()->count() === 0) {
                        $p->variants()->create(['name' => 'Reguler', 'price_diff' => 0, 'sort_order' => 1]);
                        $p->variants()->create(['name' => 'Large', 'price_diff' => self::LARGE_EXTRA, 'sort_order' => 2]);
                        $stat['varian'] += 2;
                    } else {
                        $stat['dilewati']++;
                    }
                }

                if ($grp) {
                    $p->modifierGroups()->syncWithoutDetaching(array_map(fn ($n) => $ids[$n], $grp));
                    $stat['tautan'] += count($grp);
                }
            }
        });

        $this->command?->info(sprintf(
            'Selesai: %d grup, %d pilihan, %d produk diproses, %d varian dibuat (%d produk dilewati karena sudah punya varian), %d tautan grup.',
            $stat['grup'], $stat['pilihan'], $stat['produk'], $stat['varian'], $stat['dilewati'], $stat['tautan']
        ));
        if ($missing) {
            $this->command?->warn('Produk tidak ditemukan (nama berbeda di database), dilewati: ' . implode(', ', $missing));
        }
    }
}
