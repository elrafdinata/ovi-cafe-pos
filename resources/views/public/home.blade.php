@extends('layouts.public')
@section('title', \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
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

{{-- ===== HERO ===== --}}
<section class="pub-hero relative overflow-hidden rounded-3xl text-cream px-6 text-center"
         style="background: radial-gradient(700px 340px at 85% -5%, rgba(198,142,63,.50), transparent 60%), radial-gradient(500px 300px at 0% 100%, rgba(198,142,63,.18), transparent 60%), linear-gradient(145deg,#4B2E20,#2A1810);">
    <div class="absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(245,235,221,.08) 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="relative max-w-2xl mx-auto">
        <img src="{{ asset('img/logo-putih.png') }}" alt="{{ $store['name'] }}" class="mx-auto w-32 h-32 sm:w-44 sm:h-44">
        <h1 class="mt-4 text-4xl sm:text-6xl font-extrabold tracking-tight">{{ $store['name'] }}</h1>
        <p class="text-caramel mt-3 text-lg">Pesan dari meja atau dari rumah — cepat, tanpa antre.</p>

        <div class="mt-5">
            <span class="pub-status {{ $open ? '' : 'is-off' }}"><i></i>{{ $open ? 'Pemesanan online dibuka' : 'Pemesanan online ditutup' }}</span>
        </div>

        <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('menu') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 rounded-2xl text-white font-bold shadow-xl active:scale-[.98] transition"
               style="background: linear-gradient(135deg,#D6A154,#B9802F)">{!! \App\Support\Icon::svg('cup', 'w-5 h-5') !!} Pesan sekarang</a>
            @unless (session()->has('table_token'))
            <a href="{{ route('track') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 rounded-2xl bg-white/10 text-cream font-semibold border border-white/20 hover:bg-white/15 transition">Lacak pesanan</a>
            @endunless
        </div>
    </div>
</section>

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
<section class="mb-8 text-center max-w-2xl mx-auto px-2">
    <div class="text-xs font-bold tracking-[.25em] uppercase text-caramel">Tentang kami</div>
    <h2 class="text-2xl sm:text-3xl font-extrabold text-espresso mt-2">Selamat datang di {{ $store['name'] }}</h2>
    <p class="text-espresso/80 mt-3 leading-relaxed whitespace-pre-line">{{ $about }}</p>
</section>
@endif

{{-- ===== KATEGORI ===== --}}
@if ($categories->isNotEmpty())
<section class="mb-8">
    <div class="flex flex-wrap justify-center gap-2">
        @foreach ($categories as $c)
            <a href="{{ route('menu') }}" class="px-4 py-2 rounded-full bg-white border border-cream text-espresso text-sm font-semibold shadow-sm hover:bg-cream transition">{{ $c->name }}</a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== MENU PILIHAN ===== --}}
@if ($featured->isNotEmpty())
<section class="mb-8">
    <div class="flex items-end justify-between mb-4">
        <div>
            <div class="text-xs font-bold tracking-[.25em] uppercase text-caramel">Menu pilihan</div>
            <h2 class="text-2xl font-extrabold text-espresso mt-1">Yang bisa Anda nikmati</h2>
        </div>
        <a href="{{ route('menu') }}" class="text-sm font-semibold text-espresso underline whitespace-nowrap">Semua menu</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
        @foreach ($featured as $p)
            <a href="{{ route('menu') }}" class="relative block bg-white border border-cream rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition">
                @if (in_array($p->id, $best, true)) <span class="pub-badge">Terlaris</span> @endif
                <div class="aspect-[4/3] bg-cream flex items-center justify-center text-4xl overflow-hidden">
                    @if ($p->image_url)
                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    @else
                        <span class="pub-ph" aria-hidden="true">{!! \App\Support\Icon::svg('cup', 'w-10 h-10') !!}</span>
                    @endif
                </div>
                <div class="p-3">
                    <div class="font-bold text-sm sm:text-base leading-snug line-clamp-2">{{ $p->name }}</div>
                    <div class="flex items-center justify-between mt-1.5">
                        <div class="text-caramel font-bold">Rp {{ number_format((int) $p->price, 0, ',', '.') }}</div>
                        <span class="pub-add" aria-hidden="true">{!! \App\Support\Icon::svg('plus', 'w-4 h-4') !!}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== CARA PESAN ===== --}}
<section class="mb-8">
    <div class="text-center mb-4">
        <div class="text-xs font-bold tracking-[.25em] uppercase text-caramel">Cara pesan</div>
        <h2 class="text-2xl font-extrabold text-espresso mt-1">Tiga langkah mudah</h2>
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        @foreach ([
            ['1', 'Pilih menu', 'Telusuri menu, pilih varian dan topping sesuai selera.'],
            ['2', 'Kirim pesanan', 'Isi nama dan nomor HP, lalu kirim. Kafe akan mengonfirmasi.'],
            ['3', 'Nikmati', 'Pantau status pesanan kapan saja lewat halaman Lacak.'],
        ] as [$n, $t, $d])
            <div class="bg-white border border-cream rounded-2xl p-5 shadow-sm">
                <div class="w-10 h-10 rounded-xl text-white font-extrabold flex items-center justify-center" style="background: linear-gradient(135deg,#D6A154,#B9802F)">{{ $n }}</div>
                <div class="font-bold mt-3">{{ $t }}</div>
                <p class="text-sm text-espresso/70 mt-1">{{ $d }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== LOKASI, JAM, KONTAK ===== --}}
<section class="mb-2">
    <div class="text-center mb-4">
        <div class="text-xs font-bold tracking-[.25em] uppercase text-caramel">Kunjungi kami</div>
        <h2 class="text-2xl font-extrabold text-espresso mt-1">Lokasi &amp; kontak</h2>
    </div>
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white border border-cream rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('pin', 'w-5 h-5 text-caramel') !!} Lokasi</div>
            <div class="text-sm text-espresso/75 mt-2">{{ $store['address'] ?: 'Alamat akan segera diumumkan.' }}</div>
            @if ($store['maps']) <a href="{{ $store['maps'] }}" target="_blank" rel="noopener" class="inline-block mt-3 text-sm font-semibold text-espresso underline">Buka di Google Maps</a> @endif
        </div>
        <div class="bg-white border border-cream rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('clock', 'w-5 h-5 text-caramel') !!} Jam buka</div>
            <div class="text-sm text-espresso/75 mt-2">{{ $hoursOk ? $store['hours'] : 'Jam buka akan segera diumumkan.' }}</div>
        </div>
        <div class="bg-white border border-cream rounded-2xl p-5 shadow-sm">
            <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('phone', 'w-5 h-5 text-caramel') !!} Hubungi kami</div>
            <div class="text-sm text-espresso/75 mt-2">
                @if ($phoneOk) <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="underline">{{ $store['phone'] }}</a> @else Segera diumumkan. @endif
            </div>
            @if ($store['wa']) <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="inline-block mt-3 text-sm font-semibold text-espresso underline">Chat WhatsApp</a> @endif
        </div>
    </div>
</section>
@endsection
