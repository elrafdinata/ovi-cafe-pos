<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function printJobs()
    {
        return $this->hasMany(PrintJob::class);
    }

    public function table()
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Langkah 22: pesanan yang sudah lunas otomatis selesai (setelah transaksi database tuntas). */
    protected static function booted(): void
    {
        static::saved(function (Order $o) {
            if ($o->payment_status === 'PAID' && in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                \Illuminate\Support\Facades\DB::afterCommit(fn () => $o->selesaikanOtomatis());
            }
        });
    }

    public function selesaikanOtomatis(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            $o = static::lockForUpdate()->find($this->id);
            if (! $o || $o->payment_status !== 'PAID' || ! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                return;
            }

            $dari = $o->status;
            $o->status = 'COMPLETED';
            $o->completed_at = now();
            $o->save();

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $dari,
                'to_status'   => 'COMPLETED',
                'reason'      => 'Otomatis: sudah dibayar',
                'user_id'     => auth()->id(),
            ]);

            $masihAktif = $o->dining_table_id && static::where('dining_table_id', $o->dining_table_id)
                ->whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])
                ->exists();
            if ($o->dining_table_id && ! $masihAktif) {
                DiningTable::where('id', $o->dining_table_id)->update(['status' => 'AVAILABLE']);
            }
        });
    }

    /** Pesanan selesai yang dibayar di shift yang masih terbuka tetap boleh dibatalkan (salah input). */
    public function canVoid(): bool
    {
        if ($this->status !== 'COMPLETED' || $this->payment_status !== 'PAID') {
            return false;
        }
        $shift = CashShift::where('status', 'OPEN')->latest('id')->first();
        $bayar = $this->payments()->latest('id')->first();

        return $shift && $bayar && $bayar->created_at >= $shift->opened_at;
    }
}
