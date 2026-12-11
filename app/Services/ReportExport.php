<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\BusinessDay;
use App\Support\Fmt;
use App\Support\Label;
use App\Support\PdfWriter;
use App\Support\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Data dan pembuat berkas unduhan laporan penjualan (Excel dan PDF). */
class ReportExport
{
    private const MAX_ORDERS = 5000;

    /** Semua data yang dibutuhkan kedua format. */
    public static function data(Carbon $from, Carbon $to): array
    {
        $r = SalesReport::summary($from, $to);

        // Daftar pesanan memakai hari operasional yang sama dengan ringkasan (lihat BusinessDay).
        [$wf, $wt] = BusinessDay::window($from, $to);

        $orders = DB::table('orders')
            ->leftJoin('users', 'users.id', '=', 'orders.created_by')
            ->whereBetween('orders.created_at', [$wf, $wt])
            ->orderBy('orders.created_at')
            ->limit(self::MAX_ORDERS)
            ->select([
                'orders.order_number', 'orders.created_at', 'orders.service_type', 'orders.customer_name',
                'orders.status', 'orders.payment_status', 'orders.subtotal', 'orders.discount',
                'orders.service_charge', 'orders.tax', 'orders.total', 'users.name as cashier',
            ])
            ->selectSub(
                DB::table('payments')->selectRaw('GROUP_CONCAT(DISTINCT payments.method)')->whereColumn('payments.order_id', 'orders.id'),
                'methods'
            )
            ->get();

        $products = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$wf, $wt])
            ->where('orders.status', '!=', 'CANCELLED')
            ->where('orders.payment_status', 'PAID')
            ->groupBy('order_items.name_snapshot')
            ->selectRaw('order_items.name_snapshot as name, SUM(order_items.qty) as qty, SUM(order_items.line_total) as total')
            ->orderByDesc('qty')
            ->limit(500)
            ->get();

        return [
            'r'        => $r,
            'orders'   => $orders,
            'products' => $products,
            'store'    => (string) Setting::get('store_name', 'OVI CAFE'),
            'from'     => $from,
            'to'       => $to,
            'same'     => $from->isSameDay($to),
        ];
    }

    public static function periode(Carbon $from, Carbon $to): string
    {
        return $from->isSameDay($to)
            ? $from->format('d/m/Y')
            : $from->format('d/m/Y') . ' - ' . $to->format('d/m/Y');
    }

    private static function methodText(?string $m): string
    {
        if (! $m) {
            return '-';
        }

        return collect(explode(',', $m))->map(fn ($x) => Label::method(trim($x)))->implode(' + ');
    }

    // ------------------------------------------------------------------
    // Excel
    // ------------------------------------------------------------------

    /** Membuat berkas .xlsx sementara dan mengembalikan path-nya. */
    public static function xlsx(Carbon $from, Carbon $to): string
    {
        $d = self::data($from, $to);
        $r = $d['r'];
        $head = fn (array $cols) => array_map(fn ($c) => ['v' => $c, 's' => XlsxWriter::S_HEADER], $cols);
        $bold = fn ($v) => ['v' => $v, 's' => XlsxWriter::S_BOLD];
        $boldNum = fn ($v) => ['v' => (int) $v, 's' => XlsxWriter::S_BOLDNUM];

        // --- Ringkasan ---
        $rows = [
            [['v' => $d['store'] . ' - Laporan Penjualan', 's' => XlsxWriter::S_TITLE]],
            ['Periode', self::periode($from, $to)],
            ['Dicetak', now()->format('d/m/Y H:i')],
            [['v' => 'Penjualan = pesanan lunas yang tidak dibatalkan, dihitung menurut tanggal pesanan.', 's' => XlsxWriter::S_NOTE]],
            [],
            $head(['Ringkasan', 'Nilai']),
            [$bold('Total penjualan (lunas)'), $boldNum($r['paid_total'])],
            ['Jumlah pesanan lunas', (int) $r['paid_count']],
            ['Rata-rata per pesanan', (int) $r['average']],
            ['Belum dibayar (Rp)', (int) $r['unpaid_total']],
            ['Belum dibayar (jumlah pesanan)', (int) $r['unpaid_count']],
            ['Dibatalkan (jumlah pesanan)', (int) $r['cancelled_count']],
            [],
            $head(['Rincian penjualan lunas', 'Nilai']),
            ['Subtotal', (int) $r['paid_subtotal']],
            ['Diskon', -(int) $r['paid_discount']],
            ['Service', (int) $r['paid_service']],
            ['Pajak', (int) $r['paid_tax']],
            [$bold('Total'), $boldNum($r['paid_total'])],
            [],
            $head(['Per metode pembayaran', 'Transaksi', 'Total']),
        ];
        foreach ($r['by_method'] as $m) {
            $rows[] = [Label::method($m->method), (int) $m->n, (int) $m->total];
        }
        if ($r['by_method']->isEmpty()) {
            $rows[] = ['Belum ada pembayaran'];
        }
        $rows[] = [];
        $rows[] = $head(['Per jenis layanan', 'Pesanan', 'Total']);
        foreach ($r['by_service'] as $m) {
            $rows[] = [Label::service($m->service_type), (int) $m->n, (int) $m->total];
        }
        if ($r['by_service']->isEmpty()) {
            $rows[] = ['Belum ada data'];
        }

        $x = new XlsxWriter();
        $x->addSheet('Ringkasan', $rows, [34, 18, 18]);

        // --- Produk terlaris ---
        $rows = [$head(['No', 'Produk', 'Terjual', 'Total (Rp)'])];
        foreach ($d['products'] as $i => $p) {
            $rows[] = [$i + 1, $p->name, (int) $p->qty, (int) $p->total];
        }
        if ($d['products']->isEmpty()) {
            $rows[] = ['', 'Belum ada penjualan'];
        }
        $x->addSheet('Produk', $rows, [6, 38, 12, 16]);

        // --- Per hari ---
        $rows = [$head(['Tanggal', 'Pesanan lunas', 'Total (Rp)'])];
        foreach ($r['by_day'] as $day) {
            $rows[] = [Carbon::parse($day->d)->format('d/m/Y'), (int) $day->n, (int) $day->total];
        }
        if ($r['by_day']->isEmpty()) {
            $rows[] = ['Belum ada data'];
        }
        $x->addSheet('Per Hari', $rows, [16, 16, 18]);

        // --- Daftar pesanan ---
        $rows = [$head([
            'No. pesanan', 'Tanggal', 'Jam', 'Layanan', 'Pelanggan', 'Kasir', 'Status', 'Pembayaran',
            'Metode', 'Subtotal', 'Diskon', 'Service', 'Pajak', 'Total',
        ])];
        foreach ($d['orders'] as $o) {
            $t = Carbon::parse($o->created_at);
            $rows[] = [
                $o->order_number, $t->format('d/m/Y'), $t->format('H:i'),
                Label::service($o->service_type), (string) ($o->customer_name ?? ''), (string) ($o->cashier ?? ''),
                Label::status($o->status), Label::payment($o->payment_status), self::methodText($o->methods),
                (int) $o->subtotal, (int) $o->discount, (int) $o->service_charge, (int) $o->tax, (int) $o->total,
            ];
        }
        if ($d['orders']->isEmpty()) {
            $rows[] = ['Belum ada pesanan'];
        }
        if ($d['orders']->count() >= self::MAX_ORDERS) {
            $rows[] = [['v' => 'Daftar dibatasi ' . self::MAX_ORDERS . ' pesanan pertama. Pilih periode lebih pendek untuk daftar lengkap.', 's' => XlsxWriter::S_NOTE]];
        }
        $x->addSheet('Daftar Pesanan', $rows, [20, 12, 8, 18, 18, 16, 14, 14, 16, 12, 10, 10, 10, 12]);

        $tmp = tempnam(sys_get_temp_dir(), 'ovi');
        $x->save($tmp);

        return $tmp;
    }

    // ------------------------------------------------------------------
    // PDF
    // ------------------------------------------------------------------

    public static function pdf(Carbon $from, Carbon $to): string
    {
        $d = self::data($from, $to);
        $r = $d['r'];
        $rp = fn ($n) => Fmt::rp($n);
        $periode = self::periode($from, $to);

        $pdf = new PdfWriter($d['store'] . ' - Laporan Penjualan ' . $periode);
        $pdf->title($d['store'], 'Laporan Penjualan', 'Periode: ' . $periode, 'Dicetak: ' . now()->format('d/m/Y H:i'));

        $pdf->bigTotal('Total penjualan (lunas)', $rp($r['paid_total']));

        $kv = [370, 145];
        $al = ['L', 'R'];
        $line = function (string $a, string $b, string $mode = 'row') use ($pdf, $kv, $al) {
            $pdf->row([$a, $b], $kv, $al, $mode);
        };

        $pdf->heading('Ringkasan');
        $line('Pesanan lunas', (string) $r['paid_count']);
        $line('Rata-rata per pesanan', $rp($r['average']), 'shade');
        $line('Belum dibayar (' . $r['unpaid_count'] . ' pesanan)', $rp($r['unpaid_total']));
        $line('Dibatalkan', $r['cancelled_count'] . ' pesanan', 'shade');

        $pdf->heading('Rincian penjualan lunas');
        $line('Subtotal', $rp($r['paid_subtotal']));
        $line('Diskon', '- ' . $rp($r['paid_discount']), 'shade');
        $line('Service', $rp($r['paid_service']));
        $line('Pajak', $rp($r['paid_tax']), 'shade');
        $line('Total', $rp($r['paid_total']), 'total');

        $w3 = [255, 100, 160];
        $a3 = ['L', 'R', 'R'];

        $pdf->heading('Per metode pembayaran');
        $pdf->row(['Metode', 'Transaksi', 'Total'], $w3, $a3, 'head');
        foreach ($r['by_method'] as $i => $m) {
            $pdf->row([Label::method($m->method), (string) $m->n, $rp($m->total)], $w3, $a3, $i % 2 ? 'shade' : 'row');
        }
        if ($r['by_method']->isEmpty()) {
            $pdf->note('Belum ada pembayaran.');
        }

        $pdf->heading('Per jenis layanan');
        $pdf->row(['Layanan', 'Pesanan', 'Total'], $w3, $a3, 'head');
        foreach ($r['by_service'] as $i => $m) {
            $pdf->row([Label::service($m->service_type), (string) $m->n, $rp($m->total)], $w3, $a3, $i % 2 ? 'shade' : 'row');
        }
        if ($r['by_service']->isEmpty()) {
            $pdf->note('Belum ada data.');
        }

        $wp = [30, 285, 70, 130];
        $ap = ['L', 'L', 'R', 'R'];
        $pdf->heading('Produk terlaris (15 teratas)');
        $pdf->row(['No', 'Produk', 'Terjual', 'Total'], $wp, $ap, 'head');
        foreach ($d['products']->take(15) as $i => $p) {
            $pdf->row([(string) ($i + 1), $p->name, (string) (int) $p->qty, $rp($p->total)], $wp, $ap, $i % 2 ? 'shade' : 'row');
        }
        if ($d['products']->isEmpty()) {
            $pdf->note('Belum ada penjualan.');
        }

        if (! $d['same']) {
            $pdf->heading('Per hari');
            $pdf->row(['Tanggal', 'Pesanan lunas', 'Total'], $w3, $a3, 'head');
            foreach ($r['by_day'] as $i => $day) {
                $pdf->row([Carbon::parse($day->d)->format('d/m/Y'), (string) $day->n, $rp($day->total)], $w3, $a3, $i % 2 ? 'shade' : 'row');
            }
            if ($r['by_day']->isEmpty()) {
                $pdf->note('Belum ada data.');
            }
        }

        // Daftar pesanan (maks. 400 baris di PDF; daftar lengkap ada di Excel).
        $paidOrders = $d['orders']->where('status', '!=', 'CANCELLED')->where('payment_status', 'PAID')->values();
        $wo = [92, 70, 140, 88, 125];
        $ao = ['L', 'L', 'L', 'L', 'R'];
        $pdf->heading('Daftar pesanan lunas');
        $pdf->row(['No. pesanan', 'Tanggal', 'Layanan', 'Metode', 'Total'], $wo, $ao, 'head', 8);
        foreach ($paidOrders->take(400) as $i => $o) {
            $t = Carbon::parse($o->created_at);
            $pdf->row([
                $o->order_number, $t->format('d/m H:i'), Label::service($o->service_type),
                self::methodText($o->methods), $rp($o->total),
            ], $wo, $ao, $i % 2 ? 'shade' : 'row', 8);
        }
        if ($paidOrders->isEmpty()) {
            $pdf->note('Belum ada pesanan lunas.');
        } elseif ($paidOrders->count() > 400) {
            $pdf->note('Hanya 400 pesanan pertama yang ditampilkan di PDF. Unduh Excel untuk daftar lengkap.');
        }

        return $pdf->output();
    }

    // ------------------------------------------------------------------
    // Laba rugi (Excel dan PDF)
    // ------------------------------------------------------------------

    /** Periode pembanding: sama panjang, tepat sebelum periode ini. @return array{0: Carbon, 1: Carbon} */
    public static function previousRange(Carbon $from, Carbon $to): array
    {
        $days = (int) round($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay())) + 1;
        $prevTo = $from->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        return [$prevFrom, $prevTo];
    }

    /** Persen perubahan; null bila pembanding 0. */
    public static function pct(int $cur, int $prev): ?int
    {
        return $prev === 0 ? null : (int) round(($cur - $prev) / abs($prev) * 100);
    }

    /** Baris-baris tabel laba rugi: [label, nilai ini, nilai sebelumnya, gaya]. Biaya bertanda minus. */
    private static function profitLines(array $c, array $p): array
    {
        $lines = [
            ['Subtotal penjualan lunas', $c['subtotal'], $p['subtotal'], 'row'],
            ['Diskon', -$c['discount'], -$p['discount'], 'row'],
            ['Penjualan bersih', $c['net_sales'], $p['net_sales'], 'total'],
            ['HPP (biaya bahan terjual)', -$c['hpp'], -$p['hpp'], 'row'],
            ['Laba kotor', $c['gross'], $p['gross'], 'total'],
        ];

        $cm = collect($c['expenses'])->pluck('total', 'name');
        $pm = collect($p['expenses'])->pluck('total', 'name');
        foreach ($cm->keys()->merge($pm->keys())->unique() as $name) {
            $lines[] = ['Biaya: ' . $name, -(int) ($cm[$name] ?? 0), -(int) ($pm[$name] ?? 0), 'row'];
        }
        if ($c['waste'] > 0 || $p['waste'] > 0) {
            $lines[] = ['Biaya: bahan terbuang / rusak', -$c['waste'], -$p['waste'], 'row'];
        }
        $lines[] = ['Total biaya operasional', -$c['opex'], -$p['opex'], 'total'];
        $lines[] = ['LABA BERSIH', $c['net_profit'], $p['net_profit'], 'total'];

        return $lines;
    }

    private static function notesLines(array $c): array
    {
        return [
            ['Pajak terkumpul', $c['tax']],
            ['Service charge terkumpul', $c['service']],
            ['Pembelian bahan diterima', $c['purchased']],
            ['Modal masuk', $c['capital']],
            ['Penarikan Owner', $c['withdrawals']],
            ['Utang ke supplier (saat ini)', $c['supplier_debt']],
        ];
    }

    private static function profitData(Carbon $from, Carbon $to): array
    {
        [$pf, $pt] = self::previousRange($from, $to);

        $expenses = DB::table('expenses')
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereBetween('expenses.expense_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('expenses.expense_date')->orderBy('expenses.id')
            ->select('expenses.expense_date', 'expense_categories.name as cat', 'expenses.source', 'expenses.note', 'expenses.amount')
            ->limit(2000)->get();

        return [
            'c' => FinanceReport::profit($from, $to),
            'p' => FinanceReport::profit($pf, $pt),
            'pf' => $pf, 'pt' => $pt,
            'expenses' => $expenses,
            'store' => (string) Setting::get('store_name', 'OVI CAFE'),
        ];
    }

    public static function profitXlsx(Carbon $from, Carbon $to): string
    {
        $d = self::profitData($from, $to);
        $head = fn (array $cols) => array_map(fn ($c) => ['v' => $c, 's' => XlsxWriter::S_HEADER], $cols);

        $rows = [
            [['v' => $d['store'] . ' - Laporan Laba Rugi', 's' => XlsxWriter::S_TITLE]],
            ['Periode ini', self::periode($from, $to)],
            ['Pembanding', self::periode($d['pf'], $d['pt'])],
            ['Dicetak', now()->format('d/m/Y H:i')],
            [['v' => 'Biaya ditulis minus. HPP hanya mencakup produk yang punya resep.', 's' => XlsxWriter::S_NOTE]],
            [],
            $head(['Keterangan', 'Periode ini', 'Periode sebelumnya', 'Selisih']),
        ];
        foreach (self::profitLines($d['c'], $d['p']) as [$label, $a, $b, $style]) {
            $bold = $style === 'total';
            $rows[] = [
                $bold ? ['v' => $label, 's' => XlsxWriter::S_BOLD] : $label,
                ['v' => (int) $a, 's' => $bold ? XlsxWriter::S_BOLDNUM : XlsxWriter::S_NUM],
                ['v' => (int) $b, 's' => $bold ? XlsxWriter::S_BOLDNUM : XlsxWriter::S_NUM],
                ['v' => (int) $a - (int) $b, 's' => $bold ? XlsxWriter::S_BOLDNUM : XlsxWriter::S_NUM],
            ];
        }
        $rows[] = [];
        $rows[] = $head(['Catatan (tidak dihitung sebagai pendapatan/biaya)', 'Periode ini']);
        foreach (self::notesLines($d['c']) as [$label, $v]) {
            $rows[] = [$label, (int) $v];
        }

        $x = new XlsxWriter();
        $x->addSheet('Laba Rugi', $rows, [44, 18, 20, 16]);

        $rows = [$head(['Tanggal', 'Kategori', 'Sumber', 'Keterangan', 'Jumlah (Rp)'])];
        foreach ($d['expenses'] as $e) {
            $rows[] = [
                Carbon::parse($e->expense_date)->format('d/m/Y'), $e->cat,
                $e->source === 'DRAWER' ? 'Kas laci' : 'Lainnya', (string) ($e->note ?? ''), (int) $e->amount,
            ];
        }
        if ($d['expenses']->isEmpty()) {
            $rows[] = ['Tidak ada pengeluaran pada periode ini'];
        }
        $x->addSheet('Pengeluaran', $rows, [14, 24, 12, 36, 16]);

        $tmp = tempnam(sys_get_temp_dir(), 'ovi');
        $x->save($tmp);

        return $tmp;
    }

    public static function profitPdf(Carbon $from, Carbon $to): string
    {
        $d = self::profitData($from, $to);
        $c = $d['c'];
        $money = fn ($n) => ((int) $n < 0 ? '- ' : '') . Fmt::rp(abs((int) $n));
        $periode = self::periode($from, $to);

        $pdf = new PdfWriter($d['store'] . ' - Laba Rugi ' . $periode);
        $pdf->title($d['store'], 'Laporan Laba Rugi', 'Periode: ' . $periode . '   (pembanding: ' . self::periode($d['pf'], $d['pt']) . ')', 'Dicetak: ' . now()->format('d/m/Y H:i'));
        $pdf->bigTotal('Laba bersih', $money($c['net_profit']));

        $w = [235, 140, 140];
        $a = ['L', 'R', 'R'];
        $pdf->heading('Laba rugi');
        $pdf->row(['Keterangan', 'Periode ini', 'Sebelumnya'], $w, $a, 'head');
        $i = 0;
        foreach (self::profitLines($c, $d['p']) as [$label, $x, $y, $style]) {
            $mode = $style === 'total' ? 'total' : ($i++ % 2 ? 'shade' : 'row');
            $pdf->row([$label, $money($x), $money($y)], $w, $a, $mode);
        }

        $w2 = [375, 140];
        $pdf->heading('Catatan (tidak dihitung sebagai pendapatan/biaya)');
        foreach (self::notesLines($c) as $k => [$label, $v]) {
            $pdf->row([$label, Fmt::rp($v)], $w2, ['L', 'R'], $k % 2 ? 'shade' : 'row');
        }

        $pdf->gap(8);
        $pdf->note('HPP hanya mencakup produk yang punya resep; produk tanpa resep dianggap tanpa biaya bahan.');
        $pdf->note('Pembelian bahan tidak dianggap biaya langsung karena sudah terhitung lewat HPP saat bahan dipakai.');

        return $pdf->output();
    }
}
