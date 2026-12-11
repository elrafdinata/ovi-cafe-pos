<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'bill_printed_at' => 'datetime',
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

    /** Bill induk (bila bill ini hasil pisah bill). */
    public function parent()
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    /** Bill-bill hasil pisah dari bill ini. */
    public function children()
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }

    /** Jumlah uang yang sudah masuk untuk bill ini (jumlah yang dihitung ke tagihan, bukan uang diterima). */
    public function paidAmount(): int
    {
        return (int) $this->payments->sum('amount');
    }

    /** Sisa tagihan. */
    public function remaining(): int
    {
        return max(0, (int) $this->total - $this->paidAmount());
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
