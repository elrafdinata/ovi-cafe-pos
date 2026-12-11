<?php

namespace App\Services;

use App\Support\BusinessDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan penjualan berdasarkan TANGGAL PESANAN menurut HARI OPERASIONAL (lihat BusinessDay:
 * hari berganti pada jam batas, bukan pukul 00.00). $from dan $to adalah TANGGAL (jam diabaikan).
 *  - Penjualan = pesanan LUNAS yang tidak dibatalkan.
 *  - "Belum dibayar" = pesanan tidak dibatalkan yang masih UNPAID.
 */
class SalesReport
{
    public static function summary(Carbon $from, Carbon $to): array
    {
        [$from, $to] = BusinessDay::window($from, $to);

        $orders = fn () => DB::table('orders')->whereBetween('created_at', [$from, $to]);

        $paid = $orders()
            ->where('status', '!=', 'CANCELLED')
            ->where('payment_status', 'PAID')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total),0) as total, COALESCE(SUM(subtotal),0) as subtotal,
                         COALESCE(SUM(discount),0) as discount, COALESCE(SUM(service_charge),0) as service,
                         COALESCE(SUM(tax),0) as tax')
            ->first();

        $unpaid = $orders()
            ->where('status', '!=', 'CANCELLED')
            ->where('payment_status', 'UNPAID')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total),0) as total')
            ->first();

        $cancelled = $orders()->where('status', 'CANCELLED')->count();

        $byMethod = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', 'CANCELLED')
            ->groupBy('payments.method')
            ->selectRaw('payments.method as method, COUNT(*) as n, SUM(payments.amount) as total')
            ->get();

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', 'CANCELLED')
            ->where('orders.payment_status', 'PAID')
            ->groupBy('order_items.name_snapshot')
            ->selectRaw('order_items.name_snapshot as name, SUM(order_items.qty) as qty, SUM(order_items.line_total) as total')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();

        $byService = $orders()
            ->where('status', '!=', 'CANCELLED')
            ->where('payment_status', 'PAID')
            ->groupBy('service_type')
            ->selectRaw('service_type, COUNT(*) as n, SUM(total) as total')
            ->get();

        // Dikelompokkan di PHP (bukan SQL) agar pergantian hari mengikuti jam batas operasional.
        $byDay = $orders()
            ->where('status', '!=', 'CANCELLED')
            ->where('payment_status', 'PAID')
            ->get(['created_at', 'total'])
            ->groupBy(fn ($o) => BusinessDay::dateOf($o->created_at))
            ->map(fn ($g, $d) => (object) ['d' => (string) $d, 'n' => $g->count(), 'total' => (int) $g->sum('total')])
            ->sortKeys()
            ->values();

        return [
            'paid_count'      => (int) $paid->n,
            'paid_total'      => (int) $paid->total,
            'paid_subtotal'   => (int) $paid->subtotal,
            'paid_discount'   => (int) $paid->discount,
            'paid_service'    => (int) $paid->service,
            'paid_tax'        => (int) $paid->tax,
            'unpaid_count'    => (int) $unpaid->n,
            'unpaid_total'    => (int) $unpaid->total,
            'cancelled_count' => (int) $cancelled,
            'average'         => $paid->n > 0 ? (int) round($paid->total / $paid->n) : 0,
            'by_method'       => $byMethod,
            'top_products'    => $topProducts,
            'by_service'      => $byService,
            'by_day'          => $byDay,
        ];
    }
}
