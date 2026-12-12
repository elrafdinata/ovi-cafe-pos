<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\RecipeItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Fmt;
use Illuminate\Support\Facades\DB;

/**
 * Semua perubahan stok bahan lewat sini, dan selalu dicatat di stock_movements.
 * Stok berkurang saat pesanan DIKONFIRMASI (sesuai resep); kembali saat pesanan dibatalkan.
 */
class StockService
{
    /** Satu baris riwayat + perbarui saldo bahan. Panggil di dalam transaksi. */
    public function move(
        Ingredient $ing,
        string $type,
        float $delta,
        ?float $unitCost = null,
        ?string $refType = null,
        ?int $refId = null,
        ?string $note = null,
        ?int $userId = null
    ): StockMovement {
        $new = round((float) $ing->stock + $delta, 3);

        $ing->stock = $new;
        $ing->save();

        return StockMovement::create([
            'ingredient_id' => $ing->id,
            'type'          => $type,
            'qty_change'    => round($delta, 3),
            'balance_after' => $new,
            'unit_cost'     => $unitCost,
            'ref_type'      => $refType,
            'ref_id'        => $refId,
            'note'          => $note,
            'user_id'       => $userId,
        ]);
    }

    /**
     * Kurangi stok sesuai resep untuk satu pesanan. Aman dipanggil dua kali (tidak ganda).
     * @throws OrderException bila stok tidak cukup dan stok minus tidak diizinkan.
     */
    public function consumeForOrder(Order $order): void
    {
        $already = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->where('type', 'OUT_SALE')
            ->exists();
        if ($already) {
            return;
        }

        $order->load('items');

        $this->consumeItems($order, $order->items);
    }

    /**
     * Langkah 8t: kurangi stok HANYA untuk item yang baru ditambahkan ke pesanan yang sudah berjalan.
     * Tidak memakai pemeriksaan "sudah pernah" karena stok item lama sudah dikurangi sebelumnya.
     * @throws OrderException bila stok tidak cukup dan stok minus tidak diizinkan.
     */
    public function consumeForNewItems(Order $order, $items): void
    {
        $this->consumeItems($order, $items);
    }

    /** Inti pengurangan stok sesuai resep untuk sekumpulan item pesanan. */
    private function consumeItems(Order $order, $items): void
    {
        $productIds = $items->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isEmpty()) {
            return;
        }

        $recipes = RecipeItem::whereIn('product_id', $productIds)->get()->groupBy('product_id');

        $need = [];
        foreach ($items as $it) {
            if (! $it->product_id) {
                continue;
            }
            foreach ($recipes->get($it->product_id, collect()) as $ri) {
                $need[$ri->ingredient_id] = ($need[$ri->ingredient_id] ?? 0) + (float) $ri->qty * (int) $it->qty;
            }
        }

        if (! $need) {
            return;
        }

        $ingredients   = Ingredient::whereIn('id', array_keys($need))->lockForUpdate()->get()->keyBy('id');
        $allowNegative = Setting::get('allow_negative_stock', '0') === '1';

        if (! $allowNegative) {
            foreach ($need as $id => $qty) {
                $ing = $ingredients->get($id);
                if ($ing && (float) $ing->stock + 0.0005 < $qty) {
                    throw new OrderException(
                        "Stok {$ing->name} tidak cukup (tersisa " . Fmt::qty($ing->stock) . " {$ing->unit}, dibutuhkan "
                        . Fmt::qty($qty) . " {$ing->unit}). Isi stok di menu Stok, atau izinkan stok minus di Pengaturan."
                    );
                }
            }
        }

        foreach ($need as $id => $qty) {
            $ing = $ingredients->get($id);
            if ($ing) {
                $this->move($ing, 'OUT_SALE', -$qty, (float) $ing->cost_per_unit, 'order', $order->id, 'Penjualan ' . $order->order_number);
            }
        }
    }

    /**
     * Langkah 11: sesuaikan stok saat jumlah item pesanan DIEDIT.
     * $deltas = [[product_id, selisihQty], ...]; selisih positif = porsi bertambah (stok dikurangi),
     * negatif = porsi berkurang/dihapus (stok dikembalikan). Dicatat sebagai OUT_SALE (nilai positif bila kembali)
     * agar HPP laporan (jumlah OUT_SALE + RETURN_SALE) dan pembatalan kelak tetap benar.
     * @throws OrderException bila stok tidak cukup dan stok minus tidak diizinkan.
     */
    public function adjustForEdit(Order $order, array $deltas): void
    {
        $byProduct = [];
        foreach ($deltas as [$productId, $d]) {
            if ($productId && (int) $d !== 0) {
                $byProduct[(int) $productId] = ($byProduct[(int) $productId] ?? 0) + (int) $d;
            }
        }
        if (! $byProduct) {
            return;
        }

        $recipes = RecipeItem::whereIn('product_id', array_keys($byProduct))->get()->groupBy('product_id');
        $need = [];   // ingredient_id => jumlah bersih (positif = dipakai lagi, negatif = dikembalikan)
        foreach ($byProduct as $pid => $d) {
            foreach ($recipes->get($pid, collect()) as $ri) {
                $need[$ri->ingredient_id] = ($need[$ri->ingredient_id] ?? 0) + (float) $ri->qty * $d;
            }
        }
        $need = array_filter($need, fn ($v) => abs($v) > 0.0000001);
        if (! $need) {
            return;
        }

        $ingredients   = Ingredient::whereIn('id', array_keys($need))->lockForUpdate()->get()->keyBy('id');
        $allowNegative = Setting::get('allow_negative_stock', '0') === '1';

        foreach ($need as $id => $qty) {
            $ing = $ingredients->get($id);
            if ($ing && $qty > 0 && ! $allowNegative && (float) $ing->stock + 0.0005 < $qty) {
                throw new OrderException(
                    "Stok {$ing->name} tidak cukup (tersisa " . Fmt::qty($ing->stock) . " {$ing->unit}, dibutuhkan "
                    . Fmt::qty($qty) . " {$ing->unit}). Isi stok di menu Stok, atau izinkan stok minus di Pengaturan."
                );
            }
        }

        foreach ($need as $id => $qty) {
            $ing = $ingredients->get($id);
            if ($ing) {
                $this->move($ing, 'OUT_SALE', -$qty, (float) $ing->cost_per_unit, 'order', $order->id, 'Ubah pesanan ' . $order->order_number);
            }
        }
    }

    /**
     * Langkah 12 (pisah bill): pindahkan KEPEMILIKAN catatan stok untuk porsi yang dipindah dari bill asal ke bill baru.
     * Stok bahan TIDAK berubah (item masih dijual): dicatat sepasang OUT_SALE, positif di bill asal dan negatif di bill baru,
     * sehingga membatalkan salah satu bill kelak mengembalikan stok yang tepat dan HPP laporan tetap sama.
     * $pairs = [[product_id, qty], ...]
     */
    public function transferForSplit(Order $from, Order $to, array $pairs): void
    {
        $byProduct = [];
        foreach ($pairs as [$productId, $q]) {
            if ($productId && (int) $q > 0) {
                $byProduct[(int) $productId] = ($byProduct[(int) $productId] ?? 0) + (int) $q;
            }
        }
        if (! $byProduct) {
            return;
        }

        $recipes = RecipeItem::whereIn('product_id', array_keys($byProduct))->get()->groupBy('product_id');
        $need = [];
        foreach ($byProduct as $pid => $q) {
            foreach ($recipes->get($pid, collect()) as $ri) {
                $need[$ri->ingredient_id] = ($need[$ri->ingredient_id] ?? 0) + (float) $ri->qty * $q;
            }
        }
        if (! $need) {
            return;
        }

        $ingredients = Ingredient::whereIn('id', array_keys($need))->lockForUpdate()->get()->keyBy('id');
        foreach ($need as $id => $qty) {
            $ing = $ingredients->get($id);
            if (! $ing || $qty <= 0) {
                continue;
            }
            $cost = (float) $ing->cost_per_unit;
            $this->move($ing, 'OUT_SALE', $qty, $cost, 'order', $from->id, 'Pisah bill ke ' . $to->order_number);
            $this->move($ing, 'OUT_SALE', -$qty, $cost, 'order', $to->id, 'Pisah bill dari ' . $from->order_number);
        }
    }

    /** Kembalikan stok yang pernah dikurangi untuk pesanan ini (saat dibatalkan). */
    public function returnForOrder(Order $order): void
    {
        $returned = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->where('type', 'RETURN_SALE')
            ->exists();
        if ($returned) {
            return;
        }

        $outs = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->where('type', 'OUT_SALE')
            ->get();

        foreach ($outs as $m) {
            $ing = Ingredient::lockForUpdate()->find($m->ingredient_id);
            if ($ing) {
                // Langkah 11: bertanda (bukan abs). Pengurangan item saat edit dicatat OUT_SALE bernilai positif,
                // jadi membatalkan pesanan yang sudah diedit tetap mengembalikan TEPAT stok bersihnya.
                $this->move($ing, 'RETURN_SALE', -(float) $m->qty_change, $m->unit_cost !== null ? (float) $m->unit_cost : null, 'order', $order->id, 'Pembatalan ' . $order->order_number);
            }
        }
    }

    /**
     * Terima barang dari pembelian.
     * $received: [item_id => ['qty' => float, 'total' => int]]
     */
    public function receivePurchase(PurchaseOrder $po, array $received, User $user): void
    {
        DB::transaction(function () use ($po, $received, $user) {
            $po = PurchaseOrder::lockForUpdate()->findOrFail($po->id);

            if ($po->status !== 'ORDERED') {
                throw new OrderException('Pembelian ini tidak dalam status "Dipesan".');
            }

            $po->load('items');
            $total  = 0;
            $anyQty = false;

            foreach ($po->items as $item) {
                $qty       = round((float) ($received[$item->id]['qty'] ?? 0), 3);
                $lineTotal = (int) ($received[$item->id]['total'] ?? 0);

                if ($qty < 0 || $lineTotal < 0) {
                    throw new OrderException('Jumlah dan harga tidak boleh minus.');
                }

                $item->qty_received = $qty;
                $item->line_total   = $lineTotal;
                $item->save();
                $total += $lineTotal;

                if ($qty <= 0) {
                    continue;
                }
                $anyQty = true;

                $ing = Ingredient::lockForUpdate()->findOrFail($item->ingredient_id);

                // Biaya rata-rata tertimbang
                $oldStock = max(0.0, (float) $ing->stock);
                $oldValue = $oldStock * (float) $ing->cost_per_unit;
                $newStock = $oldStock + $qty;
                $avg      = $newStock > 0 ? ($oldValue + $lineTotal) / $newStock : 0;
                $unitCost = $lineTotal / $qty;

                $ing->cost_per_unit = round($avg, 4);
                $ing->save();

                $this->move($ing, 'IN_PURCHASE', $qty, round($unitCost, 4), 'purchase', $po->id, 'Pembelian ' . $po->po_number, $user->id);
            }

            if (! $anyQty) {
                throw new OrderException('Isi jumlah yang diterima minimal pada satu bahan, atau batalkan pembelian ini.');
            }

            $po->status      = 'RECEIVED';
            $po->total       = $total;
            $po->received_at = now();
            $po->save();
        });
    }

    /** Koreksi stok manual: opname (set jumlah sebenarnya), buang/rusak, atau tambah manual. */
    public function adjust(Ingredient $ing, string $mode, float $qty, ?string $note, User $user): void
    {
        DB::transaction(function () use ($ing, $mode, $qty, $note, $user) {
            $ing = Ingredient::lockForUpdate()->findOrFail($ing->id);

            if ($mode === 'COUNT') {
                $delta = round($qty - (float) $ing->stock, 3);
                if (abs($delta) < 0.0005) {
                    throw new OrderException('Jumlah sama dengan stok di sistem, tidak ada yang perlu dikoreksi.');
                }
                $this->move($ing, 'ADJUST', $delta, null, 'manual', null,
                    'Opname: ' . ($note ?: 'hitung ulang fisik'), $user->id);
            } elseif ($mode === 'WASTE') {
                $this->move($ing, 'WASTE', -abs($qty), (float) $ing->cost_per_unit, 'manual', null, $note ?: 'Terbuang/rusak', $user->id);
            } else { // ADD
                $this->move($ing, 'IN_MANUAL', abs($qty), null, 'manual', null, $note ?: 'Tambah stok manual', $user->id);
            }
        });
    }
}
