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

    /** $bill = true: TAGIHAN sementara (belum lunas) untuk ditunjukkan ke tamu, bukan struk. */
    public static function receipt(Order $order, array $store, int $paper = 58, bool $reprint = false, bool $bill = false): string
    {
        $e  = new self($paper);
        $rp = fn ($n) => number_format((int) $n, 0, ',', '.');

        $e->init();
        $e->align('center');
        $e->logo();
        if ($reprint && ! $bill) {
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

        if ($bill) {
            $e->bold(true);
            $e->size(1, 2);
            $e->raw("TAGIHAN\n");
            $e->size(1, 1);
            $e->raw("(belum lunas)\n");
            $e->bold(false);
            $e->raw("\n");
        }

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

        $payments = $order->payments;
        $paid     = (int) $payments->sum('amount');
        $sisa     = max(0, (int) $order->total - $paid);

        if ($payments->count() === 1 && $sisa === 0 && ! $bill) {
            // Satu kali bayar lunas: tampilan struk seperti biasa
            $payment = $payments->first();
            $e->row('Bayar (' . Label::method($payment->method) . ')', $rp($payment->received));
            if ($payment->change_amount > 0) {
                $e->row('Kembali', $rp($payment->change_amount));
            }
        } elseif ($payments->count() > 0) {
            // Bayar sebagian / campur: tiap pembayaran ditulis, lalu sisanya
            foreach ($payments as $p) {
                $e->row('Bayar (' . Label::method($p->method) . ')', $rp($p->amount));
            }
            $change = (int) $payments->sum('change_amount');
            if ($change > 0) {
                $e->row('Kembali', $rp($change));
            }
            if ($sisa > 0) {
                $e->bold(true);
                $e->row('SISA', $rp($sisa));
                $e->bold(false);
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
        $e->wrap($bill ? 'Mohon dicek. Pembayaran di kasir.' : (string) ($store['footer'] ?? 'Terima kasih!'));
        $e->feed(4);

        return $e->base64();
    }

    /** KOT dapur. $round (opsional) = hanya item ronde itu (tambahan pesanan di bill terbuka). */
    public static function kot(Order $order, array $store, int $paper = 58, ?int $round = null): string
    {
        $e = new self($paper);

        $items    = $round ? $order->items->where('round', $round) : $order->items;
        $maxRound = (int) $order->items->max('round');
        $time     = ($round && $items->first()?->sent_at) ? $items->first()->sent_at : $order->created_at;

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
        $e->row('Jam', $time->format('H:i'));
        $e->row('Layanan', Label::service($order->service_type));
        if ($round && ($round > 1 || $maxRound > 1)) {
            $e->bold(true);
            $e->row('Ronde', $round . ($round > 1 ? ' (TAMBAHAN)' : ''));
            $e->bold(false);
        }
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

        if ($order->notes && (! $round || $round === 1)) {
            $e->line();
            $e->bold(true);
            $e->wrap('CATATAN PESANAN: ' . $order->notes);
            $e->bold(false);
        }

        $e->line();
        $e->feed(4);

        return $e->base64();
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

    /** Ukuran huruf: lebar 1-2, tinggi 1-2. */
    private function size(int $w, int $h): void
    {
        $w = max(1, min(2, $w));
        $h = max(1, min(2, $h));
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
