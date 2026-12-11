<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Support\BusinessDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan laba rugi sederhana.
 *   Penjualan bersih = (subtotal − diskon) pesanan LUNAS yang tidak dibatalkan
 *   HPP              = biaya bahan yang keluar karena penjualan (dicatat saat stok keluar), dikurangi pembatalan
 *   Laba kotor       = penjualan bersih − HPP
 *   Biaya operasional= pengeluaran + bahan terbuang/rusak
 *   Laba bersih      = laba kotor − biaya operasional
 * TIDAK dihitung sebagai biaya/pendapatan: pembelian bahan (sudah lewat HPP), pembayaran utang supplier,
 * modal masuk, penarikan Owner, pajak dan service charge (titipan).
 */
class FinanceReport
{
    public static function profit(Carbon $from, Carbon $to): array
    {
        // Penjualan dan HPP mengikuti hari operasional; pengeluaran/modal/penarikan memakai kolom tanggalnya sendiri.
        [$wf, $wt] = BusinessDay::window($from, $to);

        $sales = DB::table('orders')
            ->whereBetween('created_at', [$wf, $wt])
            ->where('status', '!=', 'CANCELLED')
            ->where('payment_status', 'PAID')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(subtotal),0) as subtotal, COALESCE(SUM(discount),0) as discount,
                         COALESCE(SUM(service_charge),0) as service, COALESCE(SUM(tax),0) as tax')
            ->first();

        $netSales = (int) $sales->subtotal - (int) $sales->discount;

        $hpp = (int) round((float) DB::table('stock_movements')
            ->whereBetween('created_at', [$wf, $wt])
            ->whereIn('type', ['OUT_SALE', 'RETURN_SALE'])
            ->selectRaw('COALESCE(SUM(-qty_change * COALESCE(unit_cost, 0)), 0) as v')
            ->value('v'));

        $waste = (int) round((float) DB::table('stock_movements')
            ->whereBetween('created_at', [$wf, $wt])
            ->where('type', 'WASTE')
            ->selectRaw('COALESCE(SUM(-qty_change * COALESCE(unit_cost, 0)), 0) as v')
            ->value('v'));

        $expenses = DB::table('expenses')
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereBetween('expenses.expense_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('expense_categories.name')
            ->orderByDesc(DB::raw('SUM(expenses.amount)'))
            ->selectRaw('expense_categories.name as name, SUM(expenses.amount) as total')
            ->get();

        $expenseTotal = (int) $expenses->sum('total');
        $opex         = $expenseTotal + $waste;
        $gross        = $netSales - $hpp;

        $capital = (int) DB::table('capital_entries')
            ->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $withdrawals = (int) DB::table('owner_withdrawals')
            ->whereBetween('withdrawal_date', [$from->toDateString(), $to->toDateString()])->sum('amount');

        $purchased = (int) DB::table('purchase_orders')
            ->where('status', 'RECEIVED')
            ->whereBetween('received_at', [$from, $to])->sum('total');

        $supplierDebt = PurchaseOrder::where('status', '!=', 'CANCELLED')->get()
            ->sum(fn ($p) => $p->remaining());

        return [
            'orders'        => (int) $sales->n,
            'subtotal'      => (int) $sales->subtotal,
            'discount'      => (int) $sales->discount,
            'service'       => (int) $sales->service,
            'tax'           => (int) $sales->tax,
            'net_sales'     => $netSales,
            'hpp'           => $hpp,
            'gross'         => $gross,
            'gross_pct'     => $netSales > 0 ? (int) round($gross / $netSales * 100) : 0,
            'expenses'      => $expenses,
            'expense_total' => $expenseTotal,
            'waste'         => $waste,
            'opex'          => $opex,
            'net_profit'    => $gross - $opex,
            'capital'       => $capital,
            'withdrawals'   => $withdrawals,
            'purchased'     => $purchased,
            'supplier_debt' => (int) $supplierDebt,
        ];
    }
}
