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
     * Kurangi stok sesuai resep untuk SEBAGIAN item pesanan (mis. ronde tambahan di bill terbuka).
     * Pemanggil bertanggung jawab agar item yang sama tidak diproses dua kali.
     * @throws OrderException bila stok tidak cukup dan stok minus tidak diizinkan.
     */
    public function consumeItems(Order $order, $items): void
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

        $hasSplit = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->whereIn('type', ['SPLIT_OUT', 'SPLIT_IN'])
            ->exists();

        if ($hasSplit) {
            $this->returnNetForOrder($order);

            return;
        }

        $outs = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->where('type', 'OUT_SALE')
            ->get();

        foreach ($outs as $m) {
            $ing = Ingredient::lockForUpdate()->find($m->ingredient_id);
            if ($ing) {
                $this->move($ing, 'RETURN_SALE', abs((float) $m->qty_change), $m->unit_cost !== null ? (float) $m->unit_cost : null, 'order', $order->id, 'Pembatalan ' . $order->order_number);
            }
        }
    }

    /**
     * Pembatalan bill yang terlibat pisah bill: kembalikan hanya stok yang BENAR-BENAR dipakai bill ini
     * (penjualan sendiri, dikurangi yang dipindah keluar, ditambah yang dipindah masuk).
     */
    private function returnNetForOrder(Order $order): void
    {
        $rows = StockMovement::where('ref_type', 'order')
            ->where('ref_id', $order->id)
            ->whereIn('type', ['OUT_SALE', 'SPLIT_OUT', 'SPLIT_IN'])
            ->get()
            ->groupBy('ingredient_id');

        foreach ($rows as $ingredientId => $list) {
            $net = -1 * (float) $list->sum('qty_change');   // positif = stok yang dipakai bill ini
            if ($net <= 0.0005) {
                continue;
            }

            $ing = Ingredient::lockForUpdate()->find($ingredientId);
            if (! $ing) {
                continue;
            }

            $this->move($ing, 'RETURN_SALE', $net, $this->avgCost($list), 'order', $order->id, 'Pembatalan ' . $order->order_number);
        }
    }

    /** Biaya rata-rata tertimbang dari baris penjualan / pindah masuk (null bila tidak ada biaya tercatat). */
    private function avgCost($list): ?float
    {
        $rows = $list->filter(fn ($m) => $m->unit_cost !== null && in_array($m->type, ['OUT_SALE', 'SPLIT_IN'], true));
        $qty  = (float) $rows->sum(fn ($m) => abs((float) $m->qty_change));
        if ($qty <= 0) {
            return null;
        }

        return round((float) $rows->sum(fn ($m) => abs((float) $m->qty_change) * (float) $m->unit_cost) / $qty, 4);
    }

    /**
     * Langkah 9b (pisah bill): pindahkan catatan pemakaian stok dari bill awal ke bill baru untuk item yang dipindah.
     * Saldo stok TIDAK berubah (hanya kepemilikan catatan): dicatat sebagai SPLIT_OUT (+) di bill awal dan
     * SPLIT_IN (-) di bill baru. HPP tidak terpengaruh (hanya menghitung OUT_SALE dan RETURN_SALE).
     * @param array $moved daftar [OrderItem, qty] yang kini milik bill baru
     */
    public function transferForSplit(Order $from, Order $to, array $moved): void
    {
        $productIds = collect($moved)->map(fn ($r) => $r[0]->product_id)->filter()->unique()->values();
        if ($productIds->isEmpty()) {
            return;
        }

        $recipes = RecipeItem::whereIn('product_id', $productIds)->get()->groupBy('product_id');

        $need = [];
        foreach ($moved as [$item, $qty]) {
            if (! $item->product_id) {
                continue;
            }
            foreach ($recipes->get($item->product_id, collect()) as $ri) {
                $need[$ri->ingredient_id] = ($need[$ri->ingredient_id] ?? 0) + (float) $ri->qty * (int) $qty;
            }
        }
        if (! $need) {
            return;
        }

        foreach ($need as $ingredientId => $qty) {
            $mine = StockMovement::where('ref_type', 'order')
                ->where('ref_id', $from->id)
                ->where('ingredient_id', $ingredientId)
                ->whereIn('type', ['OUT_SALE', 'SPLIT_OUT', 'SPLIT_IN'])
                ->get();

            $consumed = -1 * (float) $mine->sum('qty_change');   // yang masih tercatat dipakai bill awal
            $qty      = min((float) $qty, $consumed);
            if ($qty <= 0.0005) {
                continue;   // stok bahan ini belum pernah dipotong untuk bill awal
            }

            $ing = Ingredient::find($ingredientId);
            if (! $ing) {
                continue;
            }

            $cost = $this->avgCost($mine);
            $qty  = round($qty, 3);

            foreach ([[$from, 'SPLIT_OUT', $qty, 'Pisah bill ke ' . $to->order_number], [$to, 'SPLIT_IN', -$qty, 'Pisah bill dari ' . $from->order_number]] as [$ord, $type, $delta, $note]) {
                StockMovement::create([
                    'ingredient_id' => $ing->id,
                    'type'          => $type,
                    'qty_change'    => $delta,
                    'balance_after' => (float) $ing->stock,
                    'unit_cost'     => $cost,
                    'ref_type'      => 'order',
                    'ref_id'        => $ord->id,
                    'note'          => $note,
                    'user_id'       => null,
                ]);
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
