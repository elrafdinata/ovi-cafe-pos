@extends('layouts.public')
@section('title', \App\Models\Setting::get('store_name', 'OVI CAFE'))

@php
    $store = \App\Support\Store::info();
    $hoursOk = $store['hours'] && ! str_contains($store['hours'], 'TBD');
    $phoneOk = $store['phone'] && ! str_contains($store['phone'], 'TBD');
    $addrOk  = $store['address'] && ! str_contains($store['address'], 'TBD');
    $best    = $best ?? [];
@endphp

@push('head')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context'  => 'https://schema.org',
    '@type'     => 'CafeOrCoffeeShop',
    'name'      => $store['name'],
    'url'       => url('/'),
    'menu'      => route('menu'),
    'image'     => asset('img/logo-hitam.png'),
    'telephone' => $phoneOk ? $store['phone'] : null,
    'address'   => $addrOk ? ['@type' => 'PostalAddress', 'streetAddress' => $store['address'], 'addressCountry' => 'ID'] : null,
    'sameAs'    => array_column($store['social'] ?? [], 'url') ?: null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

{{-- ===== HERO (lebar penuh layar; ditempatkan di luar <main> oleh layouts/public) ===== --}}
@section('hero')
<section class="pub-hero">
    <i class="pub-spark" style="left:8%;--d:0s;--s:7s"></i><i class="pub-spark" style="left:22%;--d:2.4s;--s:9s"></i>
    <i class="pub-spark" style="left:47%;--d:1.2s;--s:8s"></i><i class="pub-spark" style="left:66%;--d:3.6s;--s:10s"></i>
    <i class="pub-spark" style="left:81%;--d:.6s;--s:7.5s"></i><i class="pub-spark" style="left:93%;--d:2.9s;--s:9.5s"></i>
    <div class="pub-hero-in">
        <div class="pub-hero-art">
            <div class="pub-orbit"><b></b></div>
            <img src="{{ asset('img/logo-putih.png') }}" alt="" width="290" height="290">
        </div>
        <div class="pub-hero-text">
            <div class="pub-hero-hi">Selamat datang di</div>
            <h1>@foreach (explode(' ', $store['name']) as $i => $w)<span class="pub-w" style="--i:{{ $i }}">{{ $w }}</span> @endforeach</h1>
            <p class="pub-hero-tag pub-in" style="--i:3">Pesan dari meja atau dari rumah — cepat, tanpa antre.</p>
            <div class="mt-5 pub-in" style="--i:4">
                <span class="pub-status {{ $open ? '' : 'is-off' }}"><i></i>{{ $open ? 'Pemesanan online dibuka' : 'Pemesanan online ditutup' }}</span>
            </div>
            <div class="pub-hero-actions pub-in" style="--i:5">
                <a href="{{ route('menu') }}" class="pub-btn pub-btn-gold pub-shine">{!! \App\Support\Icon::svg('cup', 'w-5 h-5') !!} Pesan sekarang</a>
                @unless (session()->has('table_token'))
                <a href="{{ route('track') }}" class="pub-btn pub-btn-ghost">Lacak pesanan</a>
                @endunless
            </div>
        </div>
    </div>
</section>
@php
    $belt = $categories->pluck('name')->all() ?: ['Kopi', 'Non-Kopi', 'Makanan', 'Snack', 'Dessert'];
@endphp
<div class="pub-marquee" aria-hidden="true">
    <div class="pub-marquee-track">
        @foreach ([1, 2] as $k)
            <div class="pub-marquee-set">
                @foreach ($belt as $w) <span>{{ $w }}</span><em></em> @endforeach
                <span>Dine-in</span><em></em><span>Ambil sendiri</span><em></em><span>Diantar</span><em></em>
            </div>
        @endforeach
    </div>
</div>
@endsection

@section('content')
{{-- ===== TENTANG KAMI ===== --}}
@if ($about !== '')
<section class="pub-about rv">
    <div class="pub-eyebrow">Tentang kami</div>
    <h2 class="pub-h2">Selamat datang di {{ $store['name'] }}</h2>
    <p class="text-espresso/80 mt-3 leading-relaxed whitespace-pre-line">{{ $about }}</p>
</section>
@endif

{{-- ===== KATEGORI (tiap chip membuka menu pada kategori itu) ===== --}}
@if ($categories->isNotEmpty())
<section class="pub-sec rv">
    <div class="pub-chips" aria-label="Kategori menu">
        @foreach ($categories as $c)
            <a href="{{ route('menu', ['kategori' => $c->id]) }}" class="pub-chip">{{ $c->name }}</a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== MENU PILIHAN ===== --}}
@if ($featured->isNotEmpty())
<section class="pub-sec">
    <div class="flex items-end justify-between gap-3 mb-4 rv">
        <div>
            <div class="pub-eyebrow is-left">Menu pilihan</div>
            <h2 class="pub-h2">Yang bisa Anda nikmati</h2>
        </div>
        <a href="{{ route('menu') }}" class="pub-more">Semua menu {!! \App\Support\Icon::svg('chevron', 'w-4 h-4') !!}</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
        @foreach ($featured as $i => $p)
            <a href="{{ route('menu') }}" class="pub-dish rv" style="--d: {{ round($i * 0.07, 2) }}s">
                @if (in_array($p->id, $best, true)) <span class="pub-badge">Terlaris</span> @endif
                <div class="pub-dish-img">
                    @if ($p->image_url)
                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" decoding="async">
                    @else
                        <span class="pub-ph" aria-hidden="true">{!! \App\Support\Icon::svg('cup', 'w-10 h-10') !!}</span>
                    @endif
                </div>
                <div class="pub-dish-body">
                    <div class="pub-dish-name">{{ $p->name }}</div>
                    <div class="pub-dish-row">
                        <div class="pub-dish-price">Rp {{ number_format((int) $p->price, 0, ',', '.') }}</div>
                        <span class="pub-add" aria-hidden="true">{!! \App\Support\Icon::svg('plus', 'w-4 h-4') !!}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== CARA PESAN ===== --}}
<section class="pub-sec">
    <div class="text-center mb-5 rv">
        <div class="pub-eyebrow">Cara pesan</div>
        <h2 class="pub-h2">Tiga langkah mudah</h2>
    </div>
    <div class="pub-steps rv">
        @foreach ([
            ['1', 'Pilih menu', 'Telusuri menu, pilih varian dan topping sesuai selera.'],
            ['2', 'Kirim pesanan', session()->has('table_token') ? 'Isi nama Anda, lalu kirim. Nomor HP boleh dikosongkan.' : 'Isi nama dan nomor HP, lalu kirim. Kafe akan mengonfirmasi.'],
            ['3', 'Nikmati', session()->has('table_token') ? 'Pesanan diantar ke meja Anda.' : 'Pantau status pesanan kapan saja lewat halaman Lacak.'],
        ] as [$n, $t, $d])
            <div class="pub-step">
                <div class="pub-step-n">{{ $n }}</div>
                <div>
                    <div class="pub-step-t">{{ $t }}</div>
                    <p class="pub-step-d">{{ $d }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== KUNJUNGI KAMI ===== --}}
<section class="pub-sec" style="margin-bottom:.5rem">
    <div class="text-center mb-5 rv">
        <div class="pub-eyebrow">Kunjungi kami</div>
        <h2 class="pub-h2">Lokasi &amp; kontak</h2>
    </div>
    <div class="pub-visit rv">
        <div class="pub-visit-info">
            <div class="pub-visit-row">
                <span class="pub-visit-ico">{!! \App\Support\Icon::svg('pin', 'w-5 h-5') !!}</span>
                <div class="min-w-0"><b>Lokasi</b><span class="v">{{ $addrOk ? $store['address'] : 'Alamat akan segera diumumkan.' }}</span></div>
            </div>
            <div class="pub-visit-row">
                <span class="pub-visit-ico">{!! \App\Support\Icon::svg('clock', 'w-5 h-5') !!}</span>
                <div class="min-w-0"><b>Jam buka</b><span class="v">{{ $hoursOk ? $store['hours'] : 'Jam buka akan segera diumumkan.' }}</span></div>
            </div>
            <div class="pub-visit-row">
                <span class="pub-visit-ico">{!! \App\Support\Icon::svg('phone', 'w-5 h-5') !!}</span>
                <div class="min-w-0"><b>Hubungi kami</b><span class="v">
                    @if ($phoneOk) <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a> @else Segera diumumkan. @endif
                </span></div>
            </div>
            @if ($store['maps'] || $store['wa'])
            <div class="pub-visit-btns">
                @if ($store['maps']) <a href="{{ $store['maps'] }}" target="_blank" rel="noopener" class="pub-btn pub-btn-line">{!! \App\Support\Icon::svg('pin', 'w-4 h-4') !!} Buka di Google Maps</a> @endif
                @if ($store['wa']) <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="pub-btn pub-btn-line">{!! \App\Support\Icon::svg('phone', 'w-4 h-4') !!} Chat WhatsApp</a> @endif
            </div>
            @endif
        </div>
        <div class="pub-visit-cta">
            <h3>Lapar? Pesan sekarang, tanpa antre.</h3>
            <p>Pilih menu favorit Anda dan kirim pesanan dalam hitungan detik.</p>
            <a href="{{ route('menu') }}" class="pub-btn pub-btn-gold">{!! \App\Support\Icon::svg('cup', 'w-5 h-5') !!} Lihat menu &amp; pesan</a>
        </div>
    </div>
</section>
@endsection
