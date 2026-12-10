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
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

{{-- ===== HERO (lebar penuh layar; ditempatkan di luar <main> oleh layouts/public) ===== --}}
@section('hero')
<section class="pub-hero">
    <div class="pub-hero-in">
        <div class="pub-hero-art"><img src="{{ asset('img/logo-putih.png') }}" alt="" width="290" height="290"></div>
        <div class="pub-hero-text">
            <h1>{{ $store['name'] }}</h1>
            <p class="pub-hero-tag">Pesan dari meja atau dari rumah — cepat, tanpa antre.</p>
            <div class="mt-5">
                <span class="pub-status {{ $open ? '' : 'is-off' }}"><i></i>{{ $open ? 'Pemesanan online dibuka' : 'Pemesanan online ditutup' }}</span>
            </div>
            <div class="pub-hero-actions">
                <a href="{{ route('menu') }}" class="pub-btn pub-btn-gold">{!! \App\Support\Icon::svg('cup', 'w-5 h-5') !!} Pesan sekarang</a>
                @unless (session()->has('table_token'))
                <a href="{{ route('track') }}" class="pub-btn pub-btn-ghost">Lacak pesanan</a>
                @endunless
            </div>
        </div>
    </div>
</section>
@endsection

@section('content')
{{-- ===== INFO CEPAT (lokasi, jam, WhatsApp) ===== --}}
<section class="pub-quick" aria-label="Info cepat">
    @if ($store['maps'])
        <a href="{{ $store['maps'] }}" target="_blank" rel="noopener" class="pub-quick-item">
    @else
        <div class="pub-quick-item">
    @endif
        <span class="pub-quick-ico">{!! \App\Support\Icon::svg('pin', 'w-5 h-5') !!}</span>
        <span class="min-w-0"><span class="pub-quick-t block">Lokasi</span><span class="pub-quick-v block">{{ $addrOk ? $store['address'] : 'Segera diumumkan' }}</span></span>
    @if ($store['maps']) </a> @else </div> @endif

    <div class="pub-quick-item">
        <span class="pub-quick-ico">{!! \App\Support\Icon::svg('clock', 'w-5 h-5') !!}</span>
        <span class="min-w-0"><span class="pub-quick-t block">Jam buka</span><span class="pub-quick-v block">{{ $hoursOk ? $store['hours'] : 'Segera diumumkan' }}</span></span>
    </div>

    @if ($store['wa'])
        <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="pub-quick-item">
    @else
        <div class="pub-quick-item">
    @endif
        <span class="pub-quick-ico">{!! \App\Support\Icon::svg('phone', 'w-5 h-5') !!}</span>
        <span class="min-w-0"><span class="pub-quick-t block">WhatsApp</span><span class="pub-quick-v block">{{ $phoneOk ? $store['phone'] : 'Segera diumumkan' }}</span></span>
    @if ($store['wa']) </a> @else </div> @endif
</section>

{{-- ===== TENTANG KAMI ===== --}}
@if ($about !== '')
<section class="pub-about">
    <div class="pub-eyebrow">Tentang kami</div>
    <h2 class="pub-h2">Selamat datang di {{ $store['name'] }}</h2>
    <p class="text-espresso/80 mt-3 leading-relaxed whitespace-pre-line">{{ $about }}</p>
</section>
@endif

{{-- ===== KATEGORI (tiap chip membuka menu pada kategori itu) ===== --}}
@if ($categories->isNotEmpty())
<section class="pub-sec">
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
    <div class="flex items-end justify-between gap-3 mb-4">
        <div>
            <div class="pub-eyebrow">Menu pilihan</div>
            <h2 class="pub-h2">Yang bisa Anda nikmati</h2>
        </div>
        <a href="{{ route('menu') }}" class="pub-more">Semua menu {!! \App\Support\Icon::svg('chevron', 'w-4 h-4') !!}</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
        @foreach ($featured as $p)
            <a href="{{ route('menu') }}" class="pub-dish">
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
    <div class="text-center mb-5">
        <div class="pub-eyebrow">Cara pesan</div>
        <h2 class="pub-h2">Tiga langkah mudah</h2>
    </div>
    <div class="pub-steps">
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
    <div class="text-center mb-5">
        <div class="pub-eyebrow">Kunjungi kami</div>
        <h2 class="pub-h2">Lokasi &amp; kontak</h2>
    </div>
    <div class="pub-visit">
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
