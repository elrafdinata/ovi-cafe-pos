<?php

namespace App\Support;

/**
 * Pembuat PDF A4 sederhana tanpa paket tambahan (font bawaan Helvetica, teks ASCII).
 * Koordinat memakai sistem "dari atas": $y bertambah ke bawah.
 */
class PdfWriter
{
    public const W = 595.28;
    public const H = 841.89;
    public const MX = 40.0;        // margin kiri/kanan
    public const TOP = 40.0;
    public const BOTTOM = 50.0;

    public const ESPRESSO = [0.294, 0.180, 0.125];
    public const CREAM = [0.961, 0.922, 0.867];
    public const GRAY = [0.45, 0.45, 0.45];
    public const BLACK = [0, 0, 0];
    public const WHITE = [1, 1, 1];

    /** Lebar karakter Helvetica (per 1000 em) untuk kode 32..126. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    private array $pages = [];
    private int $cur = -1;
    public float $y = 0;
    private string $runningTitle = '';

    public function __construct(string $runningTitle = '')
    {
        $this->runningTitle = $this->clean($runningTitle);
        $this->newPage();
    }

    // ---------------- Teks dan ukuran ----------------

    public function clean(string $s): string
    {
        $s = strtr($s, [
            "\u{2013}" => '-', "\u{2014}" => '-', "\u{2212}" => '-', "\u{00D7}" => 'x',
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201C}" => '"', "\u{201D}" => '"',
            "\u{2026}" => '...', "\u{00A0}" => ' ', "\u{2022}" => '-',
        ]);
        $s = preg_replace('/[\r\n\t]+/', ' ', $s) ?? '';

        return preg_replace('/[^\x20-\x7E]/', '', $s) ?? '';
    }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $w = 0;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($s[$i]);
            $cw = ($c >= 32 && $c <= 126) ? self::WIDTHS[$c - 32] : 556;
            if ($bold && ! ($c >= 48 && $c <= 57) && $c !== 32) {
                $cw *= 1.06;
            }
            $w += $cw;
        }

        return $w * $size / 1000;
    }

    public function fit(string $s, float $maxW, float $size, bool $bold = false): string
    {
        $s = $this->clean($s);
        if ($this->width($s, $size, $bold) <= $maxW) {
            return $s;
        }
        while ($s !== '' && $this->width($s . '..', $size, $bold) > $maxW) {
            $s = substr($s, 0, -1);
        }

        return $s . '..';
    }

    // ---------------- Halaman ----------------

    public function newPage(): void
    {
        $this->pages[] = '';
        $this->cur = count($this->pages) - 1;
        $this->y = self::TOP;

        if ($this->cur > 0 && $this->runningTitle !== '') {
            $this->textAt(self::MX, $this->y + 8, $this->runningTitle, 8, false, self::GRAY);
            $this->hline($this->y + 14, self::GRAY, 0.4);
            $this->y += 26;
        }
    }

    public function ensure(float $h): void
    {
        if ($this->y + $h > self::H - self::BOTTOM) {
            $this->newPage();
        }
    }

    public function gap(float $h): void
    {
        $this->y += $h;
    }

    public function contentWidth(): float
    {
        return self::W - 2 * self::MX;
    }

    // ---------------- Primitif gambar ----------------

    public function textAt(float $x, float $baselineY, string $s, float $size = 9, bool $bold = false, array $rgb = self::BLACK): void
    {
        $s = $this->clean($s);
        if ($s === '') {
            return;
        }
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
        $this->pages[$this->cur] .= sprintf(
            "BT /%s %s Tf %s rg %s %s Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1', $this->n($size), $this->rgb($rgb), $this->n($x), $this->n(self::H - $baselineY), $s
        );
    }

    public function rect(float $x, float $topY, float $w, float $h, array $rgb): void
    {
        $this->pages[$this->cur] .= sprintf(
            "%s rg %s %s %s %s re f\n",
            $this->rgb($rgb), $this->n($x), $this->n(self::H - $topY - $h), $this->n($w), $this->n($h)
        );
    }

    public function hline(float $y, array $rgb = self::GRAY, float $width = 0.5): void
    {
        $this->pages[$this->cur] .= sprintf(
            "%s RG %s w %s %s m %s %s l S\n",
            $this->rgb($rgb), $this->n($width), $this->n(self::MX), $this->n(self::H - $y),
            $this->n(self::W - self::MX), $this->n(self::H - $y)
        );
    }

    // ---------------- Elemen tingkat tinggi ----------------

    public function title(string $store, string $subtitle, string $periode, string $printed): void
    {
        $this->textAt(self::MX, $this->y + 18, $store, 20, true, self::ESPRESSO);
        $this->textAt(self::MX, $this->y + 38, $subtitle, 12, true);
        $this->textAt(self::MX, $this->y + 53, $periode, 9.5);
        $this->textAt(self::MX, $this->y + 66, $printed, 8, false, self::GRAY);
        $this->y += 74;
        $this->hline($this->y, self::ESPRESSO, 1.2);
        $this->y += 14;
    }

    public function heading(string $text): void
    {
        $this->ensure(48);
        $this->y += 8;
        $this->textAt(self::MX, $this->y + 11, $text, 11, true, self::ESPRESSO);
        $this->y += 18;
    }

    public function bigTotal(string $label, string $value): void
    {
        $this->ensure(54);
        $w = $this->contentWidth();
        $this->rect(self::MX, $this->y, $w, 46, self::CREAM);
        $this->textAt(self::MX + 12, $this->y + 16, $label, 9, false, self::ESPRESSO);
        $this->textAt(self::MX + 12, $this->y + 37, $value, 20, true, self::ESPRESSO);
        $this->y += 54;
    }

    public function note(string $text, float $size = 8): void
    {
        $this->ensure(14);
        $this->textAt(self::MX, $this->y + 9, $this->fit($text, $this->contentWidth(), $size), $size, false, self::GRAY);
        $this->y += 13;
    }

    /**
     * Satu baris tabel. $aligns: 'L' atau 'R' per kolom. $mode: 'row' | 'head' | 'total' | 'shade'.
     */
    public function row(array $cols, array $widths, array $aligns, string $mode = 'row', float $size = 9): void
    {
        $h = $size + 8;
        $this->ensure($h);
        $x0 = self::MX;
        $total = array_sum($widths);
        $bold = in_array($mode, ['head', 'total'], true);
        $color = self::BLACK;

        if ($mode === 'head') {
            $this->rect($x0, $this->y, $total, $h, self::ESPRESSO);
            $color = self::WHITE;
        } elseif ($mode === 'shade') {
            $this->rect($x0, $this->y, $total, $h, [0.985, 0.972, 0.95]);
        }

        $x = $x0;
        foreach ($cols as $i => $text) {
            $w = $widths[$i];
            $t = $this->fit((string) $text, $w - 8, $size, $bold);
            $tx = ($aligns[$i] ?? 'L') === 'R'
                ? $x + $w - 4 - $this->width($t, $size, $bold)
                : $x + 4;
            $this->textAt($tx, $this->y + $h - 5, $t, $size, $bold, $color);
            $x += $w;
        }

        if ($mode === 'total') {
            $this->hline($this->y, self::GRAY, 0.5);
        }
        $this->y += $h;
    }

    // ---------------- Keluaran ----------------

    public function output(): string
    {
        $count = count($this->pages);
        $printed = $this->runningTitle;

        // Nomor halaman.
        foreach ($this->pages as $i => $_) {
            $this->cur = $i;
            $label = 'Halaman ' . ($i + 1) . ' dari ' . $count;
            $this->textAt(self::W - self::MX - $this->width($label, 8), self::H - 28, $label, 8, false, self::GRAY);
            if ($printed !== '') {
                $this->textAt(self::MX, self::H - 28, $printed, 8, false, self::GRAY);
            }
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

        $kids = [];
        for ($i = 0; $i < $count; $i++) {
            $kids[] = (5 + 2 * $i) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        foreach ($this->pages as $i => $content) {
            $pageId = 5 + 2 * $i;
            $contentId = 6 + 2 * $i;
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->n(self::W) . ' ' . $this->n(self::H) . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream';
        }

        ksort($objects);
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref = strlen($out);
        $max = max(array_keys($objects));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($id = 1; $id <= $max; $id++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

        return $out;
    }

    private function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') ?: '0';
    }

    private function rgb(array $c): string
    {
        return $this->n($c[0]) . ' ' . $this->n($c[1]) . ' ' . $this->n($c[2]);
    }
}
