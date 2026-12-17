<!DOCTYPE html>
<html lang="id">
@php
    $rp     = fn ($n) => number_format((int) $n, 0, ',', '.');
    $width  = $paper === 80 ? 72 : 48;          // lebar area cetak (mm)
    $payment = $order->payments->last();
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order->order_number }}</title>
    <style>
        @page { size: {{ $paper }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eee; font-family: "Courier New", monospace; color: #000; }
        .bar { padding: 10px; background: #4B2E20; display: flex; gap: 8px; justify-content: center; font-family: sans-serif; }
        .bar a, .bar button { background: #C68E3F; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; font-size: 15px; text-decoration: none; }
        .bar a.back { background: #2A1810; }
        .paper { width: {{ $width }}mm; margin: 12px auto; background: #fff; padding: 3mm 2mm; font-size: 12px; line-height: 1.35; }
        .c { text-align: center; }
        .b { font-weight: bold; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row span:last-child { text-align: right; white-space: nowrap; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        .ind { padding-left: 10px; font-size: 11px; }
        .big { font-size: 15px; }
        .logo { width: 62%; height: auto; margin: 2mm 0 3mm; }
        .gap { height: 8px; }
        .lbig { font-size: 30px; line-height: 1.1; }
        .pb { page-break-after: always; break-after: page; }
        /* Label stiker minuman (Langkah 14e, mengikuti foto contoh Owner) */
        .lbl { font-family: Arial, Helvetica, sans-serif; font-size: 12px; line-height: 1.3; padding: 2.5mm; }
        .lbl-logo { text-align: center; padding-bottom: 1.5mm; }
        .lbl-logo img { width: 26mm; height: auto; }
        .lbl-c .lbl-logo img { width: 18mm; }
        .lbl-sep { border-top: 1px solid #000; margin: 1.5mm 0; }
        .lbl-item { font-size: 17px; font-weight: 700; text-transform: uppercase; line-height: 1.15; word-break: break-word; }
        .lbl-order { display: flex; justify-content: space-between; font-size: 14px; }
        .lbl-kv { display: flex; gap: 4px; font-size: 12px; text-transform: uppercase; }
        .lbl-kv .k { flex: 0 0 17mm; text-transform: none; }
        .lbl-cust { font-size: 12px; font-weight: 700; text-transform: uppercase; word-break: break-word; }
        .lbl-time { text-align: center; font-size: 11px; margin-top: 1mm; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .paper { margin: 0; }
        }
            /* Label sederhana (Langkah 26) */
        .l26 { font-family: Arial, Helvetica, sans-serif; padding: 2.5mm; line-height: 1.25; }
        .l26-head { display: flex; justify-content: space-between; align-items: baseline; }
        .l26-head b { font-size: 32px; font-weight: 800; }
        .l26-head span { font-size: 13px; }
        .l26-item { font-size: 19px; font-weight: 700; word-break: break-word; }
        .l26-vals { font-size: 13px; word-break: break-word; }
        .l26-sep { border-top: 1px solid #000; margin: 2mm 0 1.5mm; }
        .l26-cust { font-size: 18px; font-weight: 800; text-transform: uppercase; word-break: break-word; }
        .l26-foot { display: flex; justify-content: space-between; gap: 6px; font-size: 11px; }
    </style>
</head>
<body>
    <div class="bar">
        <a class="back" href="{{ route('orders.show', $order) }}">← Kembali</a>
        <button type="button" onclick="window.print()">🖨 Cetak</button>
    </div>

    @if ($doc === 'receipt' || $doc === 'both')
        <div class="paper {{ $doc === 'both' ? 'pb' : '' }}">
            <div class="c"><img class="logo" src="{{ asset('img/logo-struk.png') }}" alt="ovi cafe"></div>
            @if ($reprint) <div class="c">Cetak Ulang</div> @endif
            <div class="c b">{{ $store['name'] }}</div>
            @if ($store['address']) <div class="c">{{ $store['address'] }}</div> @endif
            @if ($store['phone']) <div class="c">{{ $store['phone'] }}</div> @endif
            <div class="gap"></div>
            <div class="row"><span>Waktu Penjualan</span><span>Kasir</span></div>
            <div class="row"><span>{{ \App\Support\StrukFormat::waktu($order->created_at) }}</span><span>{{ $order->creator->name ?? '-' }}</span></div>
            <div class="gap"></div>
            <div class="row"><span>{{ $order->order_number }}</span><span>{{ $order->table ? 'Meja ' . $order->table->label : \App\Support\Label::service($order->service_type) }}</span></div>
            @if ($order->table) <div class="row"><span>Layanan</span><span>{{ \App\Support\Label::service($order->service_type) }}</span></div> @endif
            @if ($order->customer_name) <div class="row"><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div> @endif
            <div class="line"></div>
            <div class="row"><span>Item</span><span>Jumlah</span></div>
            <div class="line"></div>

            @foreach ($order->items as $it)
                <div class="b">{{ $it->name_snapshot }}</div>
                @if ($it->variant_snapshot) <div class="ind">{{ $it->variant_snapshot }}</div> @endif
                @foreach ($it->modifiers as $m)
                    <div class="ind">+ {{ $m->name_snapshot }}@if ($m->price > 0) ({{ $rp($m->price) }})@endif</div>
                @endforeach
                @if ($it->notes) <div class="ind">“{{ $it->notes }}”</div> @endif
                <div class="row"><span>{{ $it->qty }} x {{ $rp($it->unit_price) }}</span><span>{{ $rp($it->line_total) }}</span></div>
            @endforeach

            <div class="line"></div>
            <div class="row"><span>Subtotal</span><span>{{ $rp($order->subtotal) }}</span></div>
            @if ($order->discount > 0) <div class="row"><span>Diskon</span><span>-{{ $rp($order->discount) }}</span></div> @endif
            @if ($order->service_charge > 0) <div class="row"><span>Service</span><span>{{ $rp($order->service_charge) }}</span></div> @endif
            @if ($order->tax > 0) <div class="row"><span>Pajak</span><span>{{ $rp($order->tax) }}</span></div> @endif
            <div class="row b big"><span>TOTAL</span><span>{{ $rp($order->total) }}</span></div>
            <div class="line"></div>

            @if ($payment)
                <div class="row"><span>Bayar ({{ \App\Support\Label::method($payment->method) }})</span><span>{{ $rp($payment->received) }}</span></div>
                @if ($payment->change_amount > 0) <div class="row"><span>Kembali</span><span>{{ $rp($payment->change_amount) }}</span></div> @endif
            @else
                <div class="c b">BELUM DIBAYAR</div>
            @endif

            <div class="line"></div>
            <div class="c">{{ $store['footer'] }}</div>
            @if (! empty($store['social']))
                <div class="gap"></div>
                <div class="c">Ikuti kami:</div>
                @foreach ($store['social'] as $s) <div class="c">{{ $s['label'] }} {{ $s['handle'] }}</div> @endforeach
            @endif
        </div>
    @endif

    @if ($doc === 'kot' || $doc === 'both')
        @php
            $kotItems = ($dari ?? 0) > 0 ? $order->items->where('id', '>=', $dari) : $order->items;
            $kotTime  = (($dari ?? 0) > 0 && $kotItems->first()) ? $kotItems->first()->created_at : $order->created_at;
        @endphp
        <div class="paper">
            <div class="c b big">KOT — {{ $store['name'] }}</div>
            @if (($dari ?? 0) > 0) <div class="c b big">** TAMBAHAN **</div> @endif
            <div class="line"></div>
            <div class="row b big"><span>{{ $order->order_number }}</span><span>{{ $kotTime->format('H:i') }}</span></div>
            <div class="row"><span>Layanan</span><span class="b">{{ \App\Support\Label::service($order->service_type) }}</span></div>
            @if ($order->table) <div class="row"><span>Meja</span><span class="b big">{{ $order->table->label }}</span></div> @endif
            @if ($order->customer_name) <div class="row"><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div> @endif
            <div class="line"></div>

            @foreach ($kotItems as $it)
                <div class="b big">{{ $it->qty }} x {{ $it->name_snapshot }}</div>
                @if ($it->variant_snapshot) <div class="ind">{{ $it->variant_snapshot }}</div> @endif
                @foreach ($it->modifiers as $m)
                    <div class="ind">+ {{ $m->name_snapshot }}</div>
                @endforeach
                @if ($it->notes) <div class="ind b">CATATAN: {{ $it->notes }}</div> @endif
                <div style="height:4px"></div>
            @endforeach

            @if ($order->notes)
                <div class="line"></div>
                <div class="b">CATATAN PESANAN: {{ $order->notes }}</div>
            @endif
            <div class="line"></div>
        </div>
    @endif

    {{-- Langkah 14a/14b: label stiker minuman (satu label per gelas). Desain sama dengan label thermal di APK. --}}
    @if ($doc === 'label')
        {{-- Langkah 26: label sederhana (tanpa logo), mengikuti foto stiker contoh Owner --}}
        @forelse ($labels as $u)
            @php
                $vals = [];
                foreach (($u['rows'] ?? []) as $r) {
                    if (trim((string) ($r[1] ?? '')) !== '') { $vals[] = (string) $r[1]; }
                }
                $when  = $u['tgl'] ?? ($u['datetime'] ?? $u['time']);
                $where = ($u['table'] ?? '') !== '' ? 'Meja ' . $u['table'] : '';
            @endphp
            <div class="paper l26 {{ $loop->last ? '' : 'pb' }}">
                <div class="l26-head"><b>{{ $u['short'] }}</b>@if ($u['total'] > 1)<span>{{ $u['idx'] }}/{{ $u['total'] }}</span>@endif</div>
                <div class="l26-item">{{ $u['item'] }}</div>
                @if ($vals) <div class="l26-vals">{{ implode(', ', $vals) }}</div> @endif
                <div class="l26-sep"></div>
                @if (($u['customer'] ?? '') !== '') <div class="l26-cust">{{ $u['customer'] }}</div> @endif
                <div class="l26-foot"><span>{{ $when }}</span>@if ($where !== '')<span>{{ $where }}</span>@endif</div>
            </div>
        @empty
            <div class="paper"><div class="c b">Tidak ada minuman yang perlu label.</div>
            <div class="c">Centang “Cetak label stiker” pada kategori minuman di halaman Kategori (menu Produk &gt; Kategori).</div></div>
        @endforelse
    @endif

    @if (request()->boolean('auto'))
        <script>
            // Di browser komputer, langsung buka dialog cetak. Di dalam aplikasi HP (WebView) tidak otomatis.
            if (!/; wv\)/.test(navigator.userAgent)) { window.addEventListener('load', function () { window.print(); }); }
        </script>
    @endif
</body>
</html>
