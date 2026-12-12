<!DOCTYPE html>
<html lang="id">
@php $store = \App\Support\Store::info(); @endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4B2E20">
    <title>@yield('title', $store['name'])</title>
    <meta name="description" content="@yield('meta_description', $store['name'] . ' — pesan dari meja atau dari rumah. Lihat menu, jam buka, dan lokasi kami.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $store['name'] }}">
    <meta property="og:title" content="@yield('title', $store['name'])">
    <meta property="og:description" content="@yield('meta_description', $store['name'] . ' — pesan dari meja atau dari rumah. Lihat menu, jam buka, dan lokasi kami.')">
    <meta property="og:image" content="{{ asset('img/icon-180.png') }}">
    <meta name="apple-mobile-web-app-title" content="{{ $store['name'] }}">
    <script>document.documentElement.classList.add('rv-on');</script>
    @stack('head')
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/icon-180.png') }}">
    <style>[x-cloak]{display:none !important}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
@if (file_exists(public_path('css/tw.css')))
    <link rel="stylesheet" href="{{ asset('css/tw.css') }}?v={{ filemtime(public_path('css/tw.css')) }}">
@else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                colors: { espresso: '#4B2E20', deep: '#2A1810', cream: '#F5EBDD', caramel: '#C68E3F', warm: '#FFFBF5' }
            } }
        }
    </script>
@endif
    <link rel="stylesheet" href="{{ asset('css/ovi.css') }}?v={{ @filemtime(public_path('css/ovi.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ovi-fast.css') }}?v={{ @filemtime(public_path('css/ovi-fast.css')) }}">
    <script defer src="{{ asset('js/alpine.min.js') }}?v=3.14.9"></script>
    <script src="{{ asset('js/ovi-fast.js') }}?v={{ @filemtime(public_path('js/ovi-fast.js')) }}"></script>
    <script src="{{ asset('js/ovi-nav.js') }}?v={{ @filemtime(public_path('js/ovi-nav.js')) }}"></script>
</head>
<body class="pub bg-warm text-deep font-sans min-h-screen flex flex-col">

<header class="pub-header ovi-topbar sticky top-0 z-30" style="padding-top: env(safe-area-inset-top)">
    <div class="pub-header-in">
        @unless (request()->routeIs('home'))
            <a href="{{ route('home') }}" onclick="return window.oviBack ? window.oviBack() : true;" class="ovi-back" aria-label="Kembali">{!! \App\Support\Icon::svg('back', 'w-5 h-5') !!}<span class="ovi-back-text">Kembali</span></a>
        @endunless
        <a href="{{ route('home') }}" class="pub-brand">
            <img src="{{ asset('img/logo-hitam.png') }}" alt="" class="pub-brand-logo">
            <span class="pub-brand-name">{{ $store['name'] }}</span>
        </a>
        <nav class="pub-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="pub-link {{ request()->routeIs('home') ? 'is-active' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>{!! \App\Support\Icon::svg('home', 'w-4 h-4') !!}<span>Beranda</span></a>
            <a href="{{ route('menu') }}" class="pub-link {{ request()->routeIs('menu') ? 'is-active' : '' }}" @if (request()->routeIs('menu')) aria-current="page" @endif>{!! \App\Support\Icon::svg('product', 'w-4 h-4') !!}<span>Menu</span></a>
            @unless (session()->has('table_token'))
            <a href="{{ route('track') }}" class="pub-link {{ request()->routeIs('track') ? 'is-active' : '' }}" @if (request()->routeIs('track')) aria-current="page" @endif>{!! \App\Support\Icon::svg('history', 'w-4 h-4') !!}<span>Lacak</span></a>
            @endunless
        </nav>
    </div>
</header>

@yield('hero')

<main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5">
    @yield('content')
</main>

@php
    $fHours = $store['hours'] && ! str_contains($store['hours'], 'TBD');
    $fPhone = $store['phone'] && ! str_contains($store['phone'], 'TBD');
    $fAddr  = $store['address'] && ! str_contains($store['address'], 'TBD');
@endphp
<footer class="pub-foot mt-10">
    <div class="pub-foot-in">
        <div class="pub-foot-grid">
            <div class="pub-foot-brand">
                <div class="pub-foot-logo">
                    <img src="{{ asset('img/logo-putih.png') }}" alt="" width="56" height="56">
                    <div><strong>{{ $store['name'] }}</strong><span>Pesan dari meja atau dari rumah.</span></div>
                </div>
                <p class="pub-foot-about">Minuman dan makanan untuk menemani waktu santai Anda. Pesan cepat, tanpa antre.</p>
                <div class="pub-foot-cta">
                    @if ($store['wa']) <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="pub-foot-btn is-wa">{!! \App\Support\Icon::svg('phone', 'w-4 h-4') !!} Chat WhatsApp</a> @endif
                    @if ($store['maps']) <a href="{{ $store['maps'] }}" target="_blank" rel="noopener" class="pub-foot-btn">{!! \App\Support\Icon::svg('pin', 'w-4 h-4') !!} Petunjuk arah</a> @endif
                </div>
                @if (! empty($store['social']))
                <div class="pub-foot-social">
                    <span class="pub-foot-social-t">Ikuti kami</span>
                    <div class="pub-foot-social-l">
                        @foreach ($store['social'] as $s)
                        <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="pub-soc is-{{ $s['key'] }}" aria-label="{{ $s['label'] }} {{ $s['handle'] }}">{!! \App\Support\Icon::svg($s['key'], 'w-4 h-4') !!}<span>{{ $s['handle'] }}</span></a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <nav class="pub-foot-col" aria-label="Tautan footer">
                <h4>Jelajahi</h4>
                <a href="{{ route('home') }}" class="pub-foot-link">Beranda</a>
                <a href="{{ route('menu') }}" class="pub-foot-link">Menu &amp; pesan</a>
                @unless (session()->has('table_token'))
                <a href="{{ route('track') }}" class="pub-foot-link">Lacak pesanan</a>
                @endunless
                <a href="{{ route('privacy') }}" class="pub-foot-link">Kebijakan privasi</a>
            </nav>

            <div class="pub-foot-col">
                <h4>Kunjungi kami</h4>
                <div class="pub-foot-row">
                    <span class="pub-foot-ico">{!! \App\Support\Icon::svg('pin', 'w-4 h-4') !!}</span>
                    @if ($fAddr && $store['maps'])
                        <a href="{{ $store['maps'] }}" target="_blank" rel="noopener">{{ $store['address'] }}</a>
                    @else
                        <span>{{ $fAddr ? $store['address'] : 'Alamat segera diumumkan' }}</span>
                    @endif
                </div>
                <div class="pub-foot-row">
                    <span class="pub-foot-ico">{!! \App\Support\Icon::svg('clock', 'w-4 h-4') !!}</span>
                    <span>{{ $fHours ? $store['hours'] : 'Jam buka segera diumumkan' }}</span>
                </div>
                <div class="pub-foot-row">
                    <span class="pub-foot-ico">{!! \App\Support\Icon::svg('phone', 'w-4 h-4') !!}</span>
                    @if ($fPhone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a>
                    @else
                        <span>Nomor segera diumumkan</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="pub-foot-bar">
            <span>&copy; {{ date('Y') }} {{ $store['name'] }}. Hak cipta dilindungi.</span>
            <a href="#" class="pub-foot-top" onclick="window.scrollTo({top: 0, behavior: 'smooth'}); return false;">Kembali ke atas {!! \App\Support\Icon::svg('chevron', 'w-4 h-4') !!}</a>
        </div>
    </div>
</footer>

@unless (request()->routeIs('menu'))
<div class="pub-fab" aria-label="Pintasan">
    @if ($store['wa'] || ! empty($store['social']))
    <div class="pub-fab-row">
        @foreach ($store['social'] as $s)
        <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="pub-fab-soc is-{{ $s['key'] }}" aria-label="{{ $s['label'] }} {{ $s['handle'] }}" title="{{ $s['label'] }}">{!! \App\Support\Icon::svg($s['key'], 'w-5 h-5') !!}</a>
        @endforeach
        @if ($store['wa'])
        <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="pub-fab-wa" aria-label="Chat WhatsApp">{!! \App\Support\Icon::svg('phone', 'w-6 h-6') !!}</a>
        @endif
    </div>
    @endif
    <a href="{{ route('menu') }}" class="pub-fab-order">{!! \App\Support\Icon::svg('cup', 'w-5 h-5') !!}<span>Pesan</span></a>
</div>
@endunless

<script>
/* Muncul halus saat digulir (elemen .rv). Bila gagal, semua tampil otomatis agar tidak ada yang tersembunyi. */
(function () {
    var els = [].slice.call(document.querySelectorAll('.rv'));
    function all() { els.forEach(function (e) { e.classList.add('in'); }); }
    if (!('IntersectionObserver' in window)) { all(); return; }
    var io = new IntersectionObserver(function (list) {
        list.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    els.forEach(function (e) { io.observe(e); });
    setTimeout(all, 4000);
})();
</script>
    <script defer src="{{ asset('js/ovi-picker.js') }}?v={{ @filemtime(public_path('js/ovi-picker.js')) }}"></script>
    <script defer src="{{ asset('js/ovi-dialog.js') }}?v={{ @filemtime(public_path('js/ovi-dialog.js')) }}"></script>
</body>
</html>
