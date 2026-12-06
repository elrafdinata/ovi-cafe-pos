<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hitung kas laci per shift.
 *   kas seharusnya = kas awal + penjualan TUNAI selama shift + kas masuk − kas keluar
 * (penjualan tunai = pembayaran CASH selama shift pada pesanan yang tidak dibatalkan;
 *  pembatalan pesanan yang sudah dibayar dianggap dikembalikan saat itu juga)
 */
class CashShiftService
{
    public function summary(CashShift $shift): array
    {
        $to = $shift->closed_at ?? now();

        $pay = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereBetween('payments.created_at', [$shift->opened_at, $to])
            ->where('orders.status', '!=', 'CANCELLED')
            ->groupBy('payments.method')
            ->selectRaw('payments.method as method, COUNT(*) as n, COALESCE(SUM(payments.amount),0) as total')
            ->get()
            ->keyBy('method');

        $move = DB::table('cash_movements')
            ->where('cash_shift_id', $shift->id)
            ->groupBy('type')
            ->selectRaw('type, COALESCE(SUM(amount),0) as total')
            ->get()
            ->keyBy('type');

        $cashSales = (int) ($pay->get('CASH')->total ?? 0);
        $qris      = (int) ($pay->get('QRIS')->total ?? 0);
        $transfer  = (int) ($pay->get('TRANSFER')->total ?? 0);
        $cashIn    = (int) ($move->get('IN')->total ?? 0);
        $cashOut   = (int) ($move->get('OUT')->total ?? 0);

        return [
            'orders'     => (int) $pay->sum('n'),
            'cash_sales' => $cashSales,
            'qris'       => $qris,
            'transfer'   => $transfer,
            'cash_in'    => $cashIn,
            'cash_out'   => $cashOut,
            'expected'   => (int) $shift->opening_cash + $cashSales + $cashIn - $cashOut,
        ];
    }

    public function open(int $openingCash, User $user): CashShift
    {
        return DB::transaction(function () use ($openingCash, $user) {
            if (CashShift::where('status', 'OPEN')->lockForUpdate()->exists()) {
                throw new OrderException('Masih ada shift yang terbuka. Tutup dulu shift tersebut.');
            }

            return CashShift::create([
                'opened_by'    => $user->id,
                'opened_at'    => now(),
                'opening_cash' => $openingCash,
                'status'       => 'OPEN',
            ]);
        });
    }

    public function close(CashShift $shift, int $counted, ?string $notes, User $user): CashShift
    {
        return DB::transaction(function () use ($shift, $counted, $notes, $user) {
            $s = CashShift::lockForUpdate()->findOrFail($shift->id);

            if (! $s->isOpen()) {
                throw new OrderException('Shift ini sudah ditutup.');
            }

            $s->closed_at = now();
            $sum = $this->summary($s);

            $s->expected_cash = $sum['expected'];
            $s->counted_cash  = $counted;
            $s->difference    = $counted - $sum['expected'];
            $s->closed_by     = $user->id;
            $s->notes         = $notes;
            $s->status        = 'CLOSED';
            $s->save();

            return $s;
        });
    }
}
