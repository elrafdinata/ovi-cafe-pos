<!DOCTYPE html>
<html lang="id">
@php
    $rp     = fn ($n) => number_format((int) $n, 0, ',', '.');
    $width  = $paper === 80 ? 72 : 48;          // lebar area cetak (mm)
    $payments = $order->payments;
    $paidSum  = (int) $payments->sum('amount');
    $sisa     = max(0, (int) $order->total - $paidSum);
    $isBill   = $doc === 'bill';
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
        .pb { page-break-after: always; break-after: page; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .paper { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <a class="back" href="{{ route('orders.show', $order) }}">← Kembali</a>
        <button type="button" onclick="window.print()">🖨 Cetak</button>
    </div>

    @if ($doc === 'receipt' || $doc === 'both' || $doc === 'bill')
        <div class="paper {{ $doc === 'both' ? 'pb' : '' }}">
            <div class="c"><img class="logo" src="{{ asset('img/logo-struk.png') }}" alt="ovi cafe"></div>
            @if ($reprint && ! $isBill) <div class="c">Cetak Ulang</div> @endif
            <div class="c b">{{ $store['name'] }}</div>
            @if ($store['address']) <div class="c">{{ $store['address'] }}</div> @endif
            @if ($store['phone']) <div class="c">{{ $store['phone'] }}</div> @endif
            <div class="gap"></div>
            @if ($isBill)
                <div class="c b big">TAGIHAN</div>
                <div class="c">(belum lunas)</div>
                <div class="gap"></div>
            @endif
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

            @if ($payments->count() === 1 && $sisa === 0 && ! $isBill)
                @php $payment = $payments->first(); @endphp
                <div class="row"><span>Bayar ({{ \App\Support\Label::method($payment->method) }})</span><span>{{ $rp($payment->received) }}</span></div>
                @if ($payment->change_amount > 0) <div class="row"><span>Kembali</span><span>{{ $rp($payment->change_amount) }}</span></div> @endif
            @elseif ($payments->count() > 0)
                @foreach ($payments as $p)
                    <div class="row"><span>Bayar ({{ \App\Support\Label::method($p->method) }})</span><span>{{ $rp($p->amount) }}</span></div>
                @endforeach
                @if ($payments->sum('change_amount') > 0) <div class="row"><span>Kembali</span><span>{{ $rp($payments->sum('change_amount')) }}</span></div> @endif
                @if ($sisa > 0) <div class="row b"><span>SISA</span><span>{{ $rp($sisa) }}</span></div> @endif
            @else
                <div class="c b">BELUM DIBAYAR</div>
            @endif

            <div class="line"></div>
            <div class="c">{{ $isBill ? 'Mohon dicek. Pembayaran di kasir.' : $store['footer'] }}</div>
        </div>
    @endif

    @if ($doc === 'kot' || $doc === 'both')
        @php
            $kotRound = $round ?? null;
            $kotItems = $kotRound ? $order->items->where('round', $kotRound) : $order->items;
        @endphp
        <div class="paper">
            <div class="c b big">KOT — {{ $store['name'] }}</div>
            <div class="line"></div>
            <div class="row b big"><span>{{ $order->order_number }}</span><span>{{ ($kotRound && $kotItems->first()?->sent_at ? $kotItems->first()->sent_at : $order->created_at)->format('H:i') }}</span></div>
            @if ($kotRound && ($kotRound > 1 || $order->items->max('round') > 1)) <div class="row b"><span>Ronde</span><span>{{ $kotRound }}{{ $kotRound > 1 ? ' (TAMBAHAN)' : '' }}</span></div> @endif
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

            @if ($order->notes && (! $kotRound || $kotRound === 1))
                <div class="line"></div>
                <div class="b">CATATAN PESANAN: {{ $order->notes }}</div>
            @endif
            <div class="line"></div>
        </div>
    @endif

    @if (request()->boolean('auto'))
        <script>
            // Di browser komputer, langsung buka dialog cetak. Di dalam aplikasi HP (WebView) tidak otomatis.
            if (!/; wv\)/.test(navigator.userAgent)) { window.addEventListener('load', function () { window.print(); }); }
        </script>
    @endif
</body>
</html>
