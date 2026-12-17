<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\CashShift;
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

            if (! in_array($o->status, self::ACTIVE, true) && ! $o->canVoid()) {
                throw new OrderException('Pesanan ini tidak dapat dibatalkan.');
            }

            $from      = $o->status;
            $o->status = 'CANCELLED';
            if ($o->payment_status === 'PAID') {
                $o->payment_status = 'REFUNDED';   // uang dikembalikan manual oleh kasir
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

    public function pay(Order $order, string $method, int $received, User $user): void
    {
        // Langkah 8r: menerima pembayaran wajib di dalam shift yang terbuka.
        if (! CashShift::where('status', 'OPEN')->exists()) {
            throw new OrderException('Shift kasir belum dibuka. Buka shift dulu (menu Kas & shift) sebelum mencatat transaksi.');
        }

        DB::transaction(function () use ($order, $method, $received, $user) {
            $o = Order::lockForUpdate()->findOrFail($order->id);

            if ($o->status === 'CANCELLED') {
                throw new OrderException('Pesanan sudah dibatalkan.');
            }
            if ($o->payment_status === 'PAID') {
                throw new OrderException('Pesanan ini sudah lunas.');
            }

            $total  = (int) $o->total;
            $change = 0;

            if ($method === 'CASH') {
                if ($received < $total) {
                    throw new OrderException('Uang yang diterima kurang dari total.');
                }
                $change = $received - $total;
            } else {
                $received = $total;
            }

            Payment::create([
                'order_id'      => $o->id,
                'method'        => $method,
                'amount'        => $total,
                'received'      => $received,
                'change_amount' => $change,
                'confirmed_by'  => $user->id,
            ]);

            $o->payment_status = 'PAID';
            $o->save();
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
