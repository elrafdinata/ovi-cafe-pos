<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Label;
use App\Support\StrukFormat;
use Illuminate\Support\Str;

/**
 * Pembuat perintah ESC/POS untuk printer thermal 58 mm (32 kolom) dan 80 mm (48 kolom).
 * Hasil berupa teks base64 yang dikirim ke aplikasi HP lewat jembatan JavaScript.
 * Semua teks diubah ke ASCII agar aman di printer murah.
 */
class EscPos
{
    /** Ubah ke false bila printer tidak bisa mencetak gambar (logo dilewati). */
    public const PRINT_LOGO = true;

    private string $buf = '';
    private int $paperMm = 58;
    private int $cols;

    public function __construct(int $paper = 58)
    {
        $this->cols    = $paper === 80 ? 48 : 32;
        $this->paperMm = $paper === 80 ? 80 : 58;
    }

    // ===================== Dokumen =====================

    public static function receipt(Order $order, array $store, int $paper = 58, bool $reprint = false): string
    {
        $e  = new self($paper);
        $rp = fn ($n) => number_format((int) $n, 0, ',', '.');

        $e->init();
        $e->align('center');
        $e->logo();
        if ($reprint) {
            $e->raw("Cetak Ulang\n");
        }
        $e->bold(true);
        $e->wrap((string) ($store['name'] ?? 'OVI CAFE'));
        $e->bold(false);
        if (! empty($store['address'])) {
            $e->wrap((string) $store['address']);
        }
        if (! empty($store['phone'])) {
            $e->wrap((string) $store['phone']);
        }
        $e->raw("\n");

        $e->align('left');
        $e->row('Waktu Penjualan', 'Kasir');
        $e->row(StrukFormat::waktu($order->created_at), $order->creator->name ?? '-');
        $e->raw("\n");
        $e->row($order->order_number, $order->table ? 'Meja ' . $order->table->label : Label::service($order->service_type));
        if ($order->table) {
            $e->row('Layanan', Label::service($order->service_type));
        }
        if ($order->customer_name) {
            $e->row('Pelanggan', $order->customer_name);
        }
        $e->line();
        $e->row('Item', 'Jumlah');
        $e->line();

        foreach ($order->items as $it) {
            $e->bold(true);
            $e->wrap($it->name_snapshot);
            $e->bold(false);
            if ($it->variant_snapshot) {
                $e->wrap($it->variant_snapshot, 2);
            }
            foreach ($it->modifiers as $m) {
                $e->wrap('+ ' . $m->name_snapshot . ($m->price > 0 ? ' (' . $rp($m->price) . ')' : ''), 2);
            }
            if ($it->notes) {
                $e->wrap('"' . $it->notes . '"', 2);
            }
            $e->row($it->qty . ' x ' . $rp($it->unit_price), $rp($it->line_total));
        }

        $e->line();
        $e->row('Subtotal', $rp($order->subtotal));
        if ($order->discount > 0) {
            $e->row('Diskon', '-' . $rp($order->discount));
        }
        if ($order->service_charge > 0) {
            $e->row('Service', $rp($order->service_charge));
        }
        if ($order->tax > 0) {
            $e->row('Pajak', $rp($order->tax));
        }
        $e->bold(true);
        $e->size(1, 2);
        $e->row('TOTAL', $rp($order->total));
        $e->size(1, 1);
        $e->bold(false);
        $e->line();

        $payment = $order->payments->last();
        if ($payment) {
            $e->row('Bayar (' . Label::method($payment->method) . ')', $rp($payment->received));
            if ($payment->change_amount > 0) {
                $e->row('Kembali', $rp($payment->change_amount));
            }
        } else {
            $e->align('center');
            $e->bold(true);
            $e->raw("BELUM DIBAYAR\n");
            $e->bold(false);
            $e->align('left');
        }

        $e->line();
        $e->align('center');
        $e->wrap((string) ($store['footer'] ?? 'Terima kasih!'));
        if (! empty($store['social'])) {
            $e->raw("\n");
            $e->wrap('Ikuti kami:');
            foreach ($store['social'] as $s) {
                $e->wrap($s['label'] . ' ' . $s['handle']);
            }
        }
        $e->feed(4);

        return $e->base64();
    }

    /** $fromItemId > 0 = KOT TAMBAHAN: hanya item dengan id sama atau lebih besar (item yang baru ditambahkan). */
    public static function kot(Order $order, array $store, int $paper = 58, int $fromItemId = 0): string
    {
        $e = new self($paper);

        $items = $fromItemId > 0 ? $order->items->where('id', '>=', $fromItemId) : $order->items;
        $first = $fromItemId > 0 ? $items->first() : null;

        $e->init();
        $e->align('center');
        $e->bold(true);
        $e->wrap('KOT - ' . ($store['name'] ?? 'OVI CAFE'));
        $e->size(2, 2);
        $e->raw($e->clean($order->order_number) . "\n");
        $e->size(1, 1);
        $e->bold(false);

        $e->align('left');
        $e->line();
        if ($fromItemId > 0) {
            $e->bold(true);
            $e->align('center');
            $e->raw("** TAMBAHAN **\n");
            $e->align('left');
            $e->bold(false);
        }
        $e->row('Jam', ($first ? $first->created_at : $order->created_at)->format('H:i'));
        $e->row('Layanan', Label::service($order->service_type));
        if ($order->table) {
            $e->bold(true);
            $e->size(1, 2);
            $e->row('Meja', $order->table->label);
            $e->size(1, 1);
            $e->bold(false);
        }
        if ($order->customer_name) {
            $e->row('Pelanggan', $order->customer_name);
        }
        $e->line();

        foreach ($items as $it) {
            $e->bold(true);
            $e->size(1, 2);
            $e->wrap($it->qty . ' x ' . $it->name_snapshot);
            $e->size(1, 1);
            $e->bold(false);
            if ($it->variant_snapshot) {
                $e->wrap($it->variant_snapshot, 2);
            }
            foreach ($it->modifiers as $m) {
                $e->wrap('+ ' . $m->name_snapshot, 2);
            }
            if ($it->notes) {
                $e->bold(true);
                $e->wrap('CATATAN: ' . $it->notes, 2);
                $e->bold(false);
            }
            $e->raw("\n");
        }

        if ($order->notes) {
            $e->line();
            $e->bold(true);
            $e->wrap('CATATAN PESANAN: ' . $order->notes);
            $e->bold(false);
        }

        $e->line();
        $e->feed(4);

        return $e->base64();
    }

    // ===================== Label stiker minuman (Langkah 14a, desain baru 14b) =====================

    /** Bawaan jumlah baris kosong sesudah tiap label. Bisa diubah Owner di Atur Printer (setting `label_feed`). */
    public const LABEL_FEED = 3;

    /** Maksimal tambahan (topping/modifier) yang dicetak per label; sisanya diringkas "+N tambahan". */
    public const LABEL_MAX_MODS = 4;

    /**
     * Satu entri per GELAS. Hanya item yang produknya berada di kategori dengan `print_label` = true.
     * $order->items harus sudah dimuat bersama product (withTrashed) dan product.category.
     * $fromItemId > 0 = hanya item baru (pesanan yang ditambah), sama seperti KOT tambahan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function labelUnits(Order $order, int $fromItemId = 0): array
    {
        $items = $fromItemId > 0 ? $order->items->where('id', '>=', $fromItemId) : $order->items;

        $no    = (string) $order->order_number;
        $pos   = strrpos($no, '-');
        $short = '#' . ($pos === false ? $no : substr($no, $pos + 1));

        $units = [];
        foreach ($items as $it) {
            $cat = $it->product?->category;
            if (! $cat || ! $cat->print_label) {
                continue;
            }
            // Langkah 14e: baris "Kunci : Nilai" seperti contoh Owner (Size, Sugar, Ice, Milk, Topping, ...).
            $groupOf = [];
            foreach (($it->product?->modifierGroups ?? []) as $g) {
                foreach ($g->modifiers as $m) {
                    $groupOf[mb_strtolower(trim((string) $m->name))] = (string) $g->name;
                }
            }
            $rows = [];
            if ((string) ($it->variant_snapshot ?? '') !== '') {
                $rows['Size'] = [(string) $it->variant_snapshot];
            }
            foreach ($it->modifiers as $m) {
                $name = (string) $m->name_snapshot;
                $key  = $groupOf[mb_strtolower(trim($name))] ?? 'Topping';
                $rows[$key][] = $name;
            }
            $rows = array_map(fn ($k, $v) => [(string) $k, implode(', ', $v)], array_keys($rows), $rows);
            if ((string) ($it->notes ?? '') !== '') {
                $rows[] = ['Note', (string) $it->notes];
            }

            for ($i = 0, $n = max(1, (int) $it->qty); $i < $n; $i++) {
                $units[] = [
                    'order_no' => $no,
                    'short'    => $short,
                    'customer' => (string) ($order->customer_name ?? ''),
                    'item'     => (string) $it->name_snapshot,
                    'variant'  => (string) ($it->variant_snapshot ?? ''),
                    'mods'     => $it->modifiers->pluck('name_snapshot')->map(fn ($m) => (string) $m)->all(),
                    'notes'    => (string) ($it->notes ?? ''),
                    'rows'     => $rows,
                    'service'  => Label::service((string) $order->service_type),
                    'table'    => $order->table ? trim((string) preg_replace('/^meja\s*/i', '', (string) $order->table->label)) : '',
                    'time'     => $order->created_at->format('d/m H:i'),
                    'datetime' => $order->created_at->format('d.m.Y H:i'),
                    'tgl'      => self::tglLabel($order->created_at),
                    'cashier'  => (string) ($order->creator->name ?? '-'),
                ];
            }
        }

        $total = count($units);
        foreach ($units as $k => &$u) {
            $u['idx']   = $k + 1;
            $u['total'] = $total;
        }
        unset($u);

        return $units;
    }

    /** Semua label (satu per gelas) dalam satu data cetak. */
    public static function label(array $units, array $store, int $paper = 58, int $feed = self::LABEL_FEED, string $style = 'full'): string
    {
        $e = new self($paper);
        foreach ($units as $u) {
            $e->drawLabel($u, $store, max(0, min(8, $feed)), $style === 'compact');
        }

        return $e->base64();
    }

    /** Contoh label untuk tombol Tes di Atur Printer (dua gelas: satu lengkap, satu sederhana). */
    public static function labelTest(int $paper, array $store, int $feed = self::LABEL_FEED, string $style = 'full'): string
    {
        $now = date('d/m H:i');

        return self::label([
            [
                'order_no' => 'OVI-261212-0005',
                'short'    => '#0005',
                'customer' => 'Dian',
                'item'     => 'Iced Caramel Latte',
                'variant'  => 'Es',
                'mods'     => ['Less ice', 'Extra shot'],
                'notes'    => 'Tanpa gula',
                'service'  => 'Makan di tempat',
                'table'    => '3',
                'time'     => $now,
                'datetime' => now()->format('d.m.Y H:i'),
                'tgl'      => self::tglLabel(now()),
                'rows'     => [['Size', 'Large'], ['Sugar', 'Normal'], ['Ice', 'Less ice'], ['Milk', 'Fresh milk'], ['Topping', 'Caramel']],
                'cashier'  => 'Ovi Cafe',
                'idx'      => 1,
                'total'    => 2,
            ],
            [
                'order_no' => 'OVI-261212-0005',
                'short'    => '#0005',
                'customer' => 'Dian',
                'item'     => 'Caramel Machiatto',
                'variant'  => '',
                'mods'     => [],
                'notes'    => '',
                'service'  => 'Makan di tempat',
                'table'    => '3',
                'time'     => $now,
                'datetime' => now()->format('d.m.Y H:i'),
                'tgl'      => self::tglLabel(now()),
                'rows'     => [],
                'cashier'  => 'Ovi Cafe',
                'idx'      => 2,
                'total'    => 2,
            ],
        ], $store, $paper, $feed, $style);
    }

    /** Maksimal baris "Kunci : Nilai" di label; sisanya diringkas "Lainnya : +N". */
    public const LABEL_MAX_ROWS = 7;

    /** Tanggal-jam singkat untuk label, mis. "17 Des 2026 20:03" (bulan Indonesia, tidak bergantung locale Carbon). */
    public static function tglLabel($dt): string
    {
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $dt->format('j') . ' ' . $bln[(int) $dt->format('n')] . ' ' . $dt->format('Y H:i');
    }

    /**
     * Desain label SEDERHANA (Langkah 26, mengikuti foto stiker contoh Owner; tanpa logo):
     *   #0004 (besar) ................ 1/3
     *   Americano
     *   Normal Ice, Normal Sugar
     *   --------------------------------
     *   JENNIE
     *   17 Des 2026 20:03 ........ Meja 3
     * Varian/topping/catatan hanya NILAI-nya, digabung koma (maks. 3 baris). Gaya Ringkas = sama.
     */
    private function drawLabel(array $d, array $store, int $feed, bool $compact = false): void
    {
        $this->init();
        $this->align('left');

        // Baris 1: nomor pesanan besar di kiri, urutan gelas di kanan (hanya bila gelas > 1)
        $short = substr($this->clean((string) ($d['short'] ?? '')), 0, $this->cols);
        $idx   = ((int) ($d['total'] ?? 1)) > 1 ? ($d['idx'] . '/' . $d['total']) : '';
        $w     = max(1, min(2, (int) floor(($this->cols - strlen($idx) - 1) / max(1, strlen($short)))));
        $gap   = max(1, $this->cols - strlen($short) * $w - strlen($idx));

        $this->bold(true);
        $this->size($w, 2);
        $this->raw($short);
        $this->size(1, 1);
        $this->raw(($idx === '' ? '' : str_repeat(' ', $gap) . $idx) . "\n");

        // Baris 2: nama minuman
        $this->wrapScaled((string) ($d['item'] ?? ''), 1, 2);
        $this->bold(false);

        // Baris 3: nilai varian/topping/catatan, digabung koma
        $vals = [];
        foreach (($d['rows'] ?? []) as $r) {
            $v = trim((string) ($r[1] ?? ''));
            if ($v !== '') {
                $vals[] = $v;
            }
        }
        if ($vals) {
            $lines = explode("\n", wordwrap($this->clean(implode(', ', $vals)), $this->cols, "\n", true));
            if (count($lines) > 3) {
                $lines    = array_slice($lines, 0, 3);
                $lines[2] = substr($lines[2], 0, max(0, $this->cols - 3)) . '...';
            }
            foreach ($lines as $l) {
                $this->raw($l . "\n");
            }
        }

        $this->line();

        // Nama pelanggan lalu tanggal-jam (+ meja bila ada)
        $cust = trim((string) ($d['customer'] ?? ''));
        if ($cust !== '') {
            $this->bold(true);
            $this->wrapScaled(strtoupper($cust), 1, 2);
            $this->bold(false);
        }
        $when  = $this->clean((string) ($d['tgl'] ?? $d['datetime'] ?? $d['time'] ?? ''));
        $where = ((string) ($d['table'] ?? '')) !== '' ? 'Meja ' . $this->clean((string) $d['table']) : '';
        $this->raw($this->twoCols($when, $where));

        $this->feed($feed);
    }

    /** Satu baris "Kunci   : NILAI" dengan titik dua rata; nilai panjang dipotong dan menjorok. */
    private function kv(string $key, string $value, int $kw): void
    {
        $key   = str_pad(substr($this->clean($key), 0, $kw), $kw);
        $width = max(6, $this->cols - $kw - 3);
        $lines = explode("\n", wordwrap($value, $width, "\n", true));
        foreach ($lines as $i => $l) {
            $this->raw(($i === 0 ? $key . ' : ' : str_repeat(' ', $kw + 3)) . $l . "\n");
        }
    }

    /** Kiri dan kanan dalam satu baris, dengan memperhitungkan ukuran huruf lebar 1 (dipakai bersama size(1, n)). */
    private function twoCols(string $left, string $right): string
    {
        $gap = max(1, $this->cols - strlen($left) - strlen($right));

        return $left . ($right === '' ? '' : str_repeat(' ', $gap) . $right) . "\n";
    }

    /** Logo kecil untuk label. Mengembalikan false bila tidak dicetak. */
    private function labelLogo(bool $compact): bool
    {
        $file = resource_path('escpos/label-logo-' . $this->paperMm . ($compact ? '-kecil' : '') . '.bin');
        if (! self::PRINT_LOGO || ! is_file($file)) {
            return false;
        }
        $this->raw((string) file_get_contents($file));

        return true;
    }

    /**
     * Teks besar: huruf 2x2 bila muat satu baris (setengah lebar kertas), kalau tidak huruf tinggi 1x2
     * yang dipotong per kata. Dipakai untuk nama minuman dan nama pelanggan.
     */
    private function bigText(string $s): void
    {
        $s = $this->clean($s);
        if ($s === '') {
            return;
        }
        if (strlen($s) <= (int) floor($this->cols / 2)) {
            $this->wrapScaled($s, 2, 2);
        } else {
            $this->wrapScaled($s, 1, 2);
        }
    }

    /** Cetak teks dengan ukuran huruf $w x $h; lebar potong baris disesuaikan agar tidak melebihi kertas. */
    private function wrapScaled(string $s, int $w, int $h, int $indent = 0): void
    {
        $s = $this->clean($s);
        if ($s === '') {
            return;
        }
        $width = max(4, (int) floor($this->cols / $w) - $indent);
        $this->size($w, $h);
        foreach (explode("\n", wordwrap($s, $width, "\n", true)) as $l) {
            $this->raw(str_repeat(' ', $indent) . $l . "\n");
        }
        $this->size(1, 1);
    }

    public static function test(int $paper = 58, string $title = 'TES CETAK'): string
    {
        $e = new self($paper);

        $e->init();
        $e->align('center');
        $e->bold(true);
        $e->size(2, 2);
        $e->raw($e->clean($title) . "\n");
        $e->size(1, 1);
        $e->bold(false);
        $e->raw("OVI CAFE POS\n");
        $e->align('left');
        $e->line();
        $e->row('Kertas', $paper . ' mm');
        $e->row('Kolom', (string) $e->cols);
        $e->row('Kiri', 'Kanan');
        $e->line();
        $e->raw(substr(str_repeat('1234567890', 5), 0, $e->cols) . "\n");
        $e->align('center');
        $e->raw("Printer siap dipakai\n");
        $e->feed(4);

        return $e->base64();
    }

    // ===================== Perintah dasar =====================

    private function raw(string $s): void
    {
        $this->buf .= $s;
    }

    /** Cetak logo (gambar hitam putih yang sudah disiapkan di resources/escpos). */
    private function logo(): void
    {
        if (! self::PRINT_LOGO) {
            return;
        }
        $file = resource_path('escpos/logo-' . $this->paperMm . '.bin');
        if (is_file($file)) {
            $this->raw((string) file_get_contents($file));
            $this->raw("\n");
        }
    }

    private function init(): void
    {
        $this->raw("\x1B\x40");
    }

    private function align(string $a): void
    {
        $n = ['left' => 0, 'center' => 1, 'right' => 2][$a] ?? 0;
        $this->raw("\x1B\x61" . chr($n));
    }

    private function bold(bool $on): void
    {
        $this->raw("\x1B\x45" . chr($on ? 1 : 0));
    }

    /** Ukuran huruf: lebar dan tinggi 1 sampai $max (bawaan 2; nomor antrean di label memakai sampai 3). */
    private function size(int $w, int $h, int $max = 2): void
    {
        $w = max(1, min($max, $w));
        $h = max(1, min($max, $h));
        $this->raw("\x1D\x21" . chr((($w - 1) << 4) | ($h - 1)));
    }

    private function feed(int $n): void
    {
        $this->raw("\x1B\x64" . chr(max(0, min(10, $n))));
    }

    private function line(): void
    {
        $this->raw(str_repeat('-', $this->cols) . "\n");
    }

    /** Teks panjang dipotong per kata sesuai lebar kertas. */
    private function wrap(string $s, int $indent = 0): void
    {
        $s     = $this->clean($s);
        $width = max(8, $this->cols - $indent);
        foreach (explode("\n", wordwrap($s, $width, "\n", true)) as $l) {
            $this->raw(str_repeat(' ', $indent) . $l . "\n");
        }
    }

    /** Baris dengan teks kiri dan kanan. */
    private function row(string $left, string $right): void
    {
        $left  = $this->clean($left);
        $right = $this->clean($right);
        $max   = max(8, $this->cols - strlen($right) - 1);
        $lines = explode("\n", wordwrap($left, $max, "\n", true));
        $last  = (string) array_pop($lines);

        foreach ($lines as $l) {
            $this->raw($l . "\n");
        }

        $gap = max(1, $this->cols - strlen($last) - strlen($right));
        $this->raw($last . str_repeat(' ', $gap) . $right . "\n");
    }

    private function clean(string $s): string
    {
        return preg_replace('/[^\x20-\x7E]/', '', Str::ascii($s)) ?? '';
    }

    private function base64(): string
    {
        return base64_encode($this->buf);
    }
}
