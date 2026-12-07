<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Voucher;

class VoucherService
{
    /**
     * Periksa voucher dan hitung potongan.
     * @throws OrderException dengan pesan yang aman ditampilkan ke pelanggan/kasir.
     */
    public function evaluate(string $code, int $subtotal, bool $lock = false): array
    {
        $code  = strtoupper(trim($code));
        $query = Voucher::where('code', $code);
        if ($lock) {
            $query->lockForUpdate();
        }
        $v = $query->first();

        if (! $v || ! $v->is_active) {
            throw new OrderException('Kode voucher tidak ditemukan atau tidak aktif.');
        }

        $today = now()->toDateString();
        if ($v->starts_on && $today < $v->starts_on->toDateString()) {
            throw new OrderException('Voucher ini belum berlaku.');
        }
        if ($v->ends_on && $today > $v->ends_on->toDateString()) {
            throw new OrderException('Voucher ini sudah kedaluwarsa.');
        }
        if ($v->usage_limit !== null && (int) $v->used_count >= (int) $v->usage_limit) {
            throw new OrderException('Kuota voucher ini sudah habis.');
        }
        if ($subtotal < (int) $v->min_purchase) {
            throw new OrderException('Minimal belanja Rp ' . number_format((int) $v->min_purchase, 0, ',', '.') . ' untuk memakai voucher ini.');
        }

        if ($v->type === 'PERCENT') {
            $discount = (int) round($subtotal * min((int) $v->value, 100) / 100);
            if ($v->max_discount) {
                $discount = min($discount, (int) $v->max_discount);
            }
        } else {
            $discount = (int) $v->value;
        }
        $discount = min($discount, $subtotal);

        if ($discount <= 0) {
            throw new OrderException('Voucher ini tidak memberi potongan untuk pesanan ini.');
        }

        return ['voucher' => $v, 'discount' => $discount];
    }

    /** Untuk tampilan (tidak mengubah kuota). */
    public function preview(string $code, int $subtotal): array
    {
        $r = $this->evaluate($code, $subtotal);

        return ['discount' => $r['discount'], 'label' => $r['voucher']->name . ' (' . $r['voucher']->code . ')'];
    }

    /** Dipakai saat pesanan dibuat: kunci baris voucher, periksa ulang, tambah pemakaian. */
    public function consume(string $code, int $subtotal): array
    {
        $r = $this->evaluate($code, $subtotal, true);
        $r['voucher']->increment('used_count');

        return $r;
    }

    /** Kembalikan kuota saat pesanan dibatalkan. */
    public function release(Order $order): void
    {
        if ($order->voucher_id) {
            Voucher::where('id', $order->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
        }
    }
}
