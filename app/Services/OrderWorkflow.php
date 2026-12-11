<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\User;
use App\Support\Label;
use Illuminate\Support\Facades\DB;

/** Perubahan status, pembatalan, dan pelunasan pesanan. */
class OrderWorkflow
{
    public const ACTIVE = ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'];

    /** Status tujuan yang boleh dipilih dari status sekarang. */
    public function allowedNext(Order $order): array
    {
        return match ($order->status) {
            'PENDING'   => ['CONFIRMED'],
            'CONFIRMED' => ['PREPARING', 'COMPLETED'],
            'PREPARING' => ['READY', 'COMPLETED'],
            'READY'     => ['COMPLETED'],
            default     => [],
        };
    }

    public function advance(Order $order, string $to, User $user): void
    {
        DB::transaction(function () use ($order, $to, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($to, $this->allowedNext($o), true)) {
                throw new OrderException('Perubahan status tidak diizinkan dari "' . Label::status($o->status) . '".');
            }

            if ($to === 'COMPLETED' && $o->payment_status !== 'PAID') {
                throw new OrderException('Pesanan belum lunas. Tandai lunas dulu sebelum menyelesaikan.');
            }

            $from      = $o->status;
            $o->status = $to;
            if ($to === 'CONFIRMED') {
                $o->confirmed_at = now();
            }
            if ($to === 'COMPLETED') {
                $o->completed_at = now();
            }
            $o->save();

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $from,
                'to_status'   => $to,
                'reason'      => null,
                'user_id'     => $user->id,
            ]);

            if ($to === 'CONFIRMED') {
                app(StockService::class)->consumeForOrder($o);
            }

            if ($to === 'CONFIRMED' && $o->dining_table_id) {
                DiningTable::where('id', $o->dining_table_id)->update(['status' => 'OCCUPIED']);
            }

            if ($to === 'COMPLETED') {
                $this->releaseTable($o);
            }
        });
    }

    public function cancel(Order $order, string $reason, User $user): void
    {
        DB::transaction(function () use ($order, $reason, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($o->status, self::ACTIVE, true)) {
                throw new OrderException('Pesanan ini tidak dapat dibatalkan.');
            }

            $from      = $o->status;
            $o->status = 'CANCELLED';
            if (in_array($o->payment_status, ['PAID', 'PARTIAL'], true)) {
                $o->payment_status = 'REFUNDED';   // uang (lunas atau sebagian) dikembalikan manual oleh kasir
            }
            $o->cancel_reason = $reason;
            $o->save();

            app(StockService::class)->returnForOrder($o);
            app(VoucherService::class)->release($o);

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $from,
                'to_status'   => 'CANCELLED',
                'reason'      => $reason,
                'user_id'     => $user->id,
            ]);

            $this->releaseTable($o);
        });
    }

    /**
     * Terima pembayaran. $amount = jumlah yang dihitung ke tagihan (null = seluruh sisa).
     * Boleh dipanggil berkali-kali (bayar sebagian / campur tunai + QRIS); lunas bila total pembayaran >= total.
     * @return array{paid: bool, amount: int, change: int, remaining: int}
     * @throws OrderException
     */
    public function pay(Order $order, string $method, int $received, User $user, ?int $amount = null): array
    {
        return DB::transaction(function () use ($order, $method, $received, $user, $amount) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->status === 'CANCELLED') {
                throw new OrderException('Pesanan sudah dibatalkan.');
            }
            if ($o->payment_status === 'PAID') {
                throw new OrderException('Pesanan ini sudah lunas.');
            }
            if ($o->payment_status === 'REFUNDED') {
                throw new OrderException('Pesanan ini sudah dikembalikan dananya.');
            }

            $paidSoFar = (int) Payment::where('order_id', $o->id)->sum('amount');
            $due       = max(0, (int) $o->total - $paidSoFar);

            if ($amount === null) {
                $amount = $due;
            } else {
                if ($amount < 1) {
                    throw new OrderException('Jumlah bayar harus lebih dari nol.');
                }
                if ($amount > $due) {
                    throw new OrderException('Jumlah bayar melebihi sisa tagihan (Rp ' . number_format($due, 0, ',', '.') . ').');
                }
            }

            $change = 0;

            if ($method === 'CASH') {
                if ($received < $amount) {
                    throw new OrderException('Uang yang diterima kurang dari jumlah yang dibayar.');
                }
                $change = $received - $amount;
            } else {
                $received = $amount;
            }

            Payment::create([
                'order_id'      => $o->id,
                'method'        => $method,
                'amount'        => $amount,
                'received'      => $received,
                'change_amount' => $change,
                'confirmed_by'  => $user->id,
            ]);

            $remaining = max(0, (int) $o->total - ($paidSoFar + $amount));

            $o->payment_status = $remaining === 0 ? 'PAID' : 'PARTIAL';
            $o->save();

            return [
                'paid'      => $remaining === 0,
                'amount'    => $amount,
                'change'    => $change,
                'remaining' => $remaining,
            ];
        });
    }

    private function releaseTable(Order $o): void
    {
        if (! $o->dining_table_id) {
            return;
        }

        $stillActive = Order::where('dining_table_id', $o->dining_table_id)
            ->where('id', '!=', $o->id)
            ->whereIn('status', self::ACTIVE)
            ->exists();

        if (! $stillActive) {
            DiningTable::where('id', $o->dining_table_id)->update(['status' => 'AVAILABLE']);
        }
    }
}
