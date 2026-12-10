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
    @stack('head')
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/icon-180.png') }}">
    <style>[x-cloak]{display:none !important}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="{{ asset('js/ovi-fast.js') }}?v={{ @filemtime(public_path('js/ovi-fast.js')) }}"></script>
    <script src="{{ asset('js/ovi-nav.js') }}?v={{ @filemtime(public_path('js/ovi-nav.js')) }}"></script>
</head>
<body class="bg-warm text-deep font-sans min-h-screen flex flex-col">

<header class="ovi-topbar sticky top-0 z-30" style="padding-top: env(safe-area-inset-top)">
    <div class="max-w-5xl mx-auto px-4 h-[60px] flex items-center justify-between gap-3">
        @unless (request()->routeIs('home'))
            <a href="{{ route('home') }}" onclick="return window.oviBack ? window.oviBack() : true;" class="ovi-back" aria-label="Kembali">{!! \App\Support\Icon::svg('back', 'w-5 h-5') !!}<span class="ovi-back-text">Kembali</span></a>
        @endunless
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0 flex-1">
            <img src="{{ asset('img/logo-hitam.png') }}" alt="{{ $store['name'] }}" class="w-10 h-10 shrink-0">
            <span class="font-extrabold tracking-tight truncate">{{ $store['name'] }}</span>
        </a>
        <nav class="flex items-center gap-1.5 text-sm font-medium">
            @unless (session()->has('table_token'))
            <a href="{{ route('track') }}" class="px-3 py-2 rounded-xl {{ request()->routeIs('track') ? 'bg-cream text-espresso' : 'text-espresso/75 hover:bg-cream' }}">Lacak</a>
            @endunless
            @unless (request()->routeIs('menu'))
            <a href="{{ route('menu') }}" class="pub-cta">{!! \App\Support\Icon::svg('cup', 'w-4 h-4') !!} Pesan</a>
            @endunless
        </nav>
    </div>
</header>

<main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5">
    @yield('content')
</main>

<footer class="bg-deep text-cream text-sm mt-10" style="padding-bottom: env(safe-area-inset-bottom)">
    <div class="max-w-5xl mx-auto px-4 py-8 grid gap-6 sm:grid-cols-3">
        <div>
            <div class="flex items-center gap-2 font-bold text-base">
                <img src="{{ asset('img/logo-putih.png') }}" alt="{{ $store['name'] }}" class="w-12 h-12">
                {{ $store['name'] }}
            </div>
            <p class="text-cream/55 mt-2 text-xs">Pesan dari meja atau dari rumah.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($store['wa']) <a href="{{ $store['wa'] }}" target="_blank" rel="noopener" class="pub-foot-btn">{!! \App\Support\Icon::svg('phone', 'w-4 h-4') !!} WhatsApp</a> @endif
                @if ($store['maps']) <a href="{{ $store['maps'] }}" target="_blank" rel="noopener" class="pub-foot-btn">{!! \App\Support\Icon::svg('pin', 'w-4 h-4') !!} Rute</a> @endif
            </div>
        </div>
        <div class="space-y-1.5 text-cream/75">
            @if ($store['address']) <div class="flex gap-2">{!! \App\Support\Icon::svg('pin', 'w-4 h-4 mt-0.5 shrink-0 text-caramel') !!}<span>{{ $store['address'] }}</span></div> @endif
            @if ($store['hours']) <div class="flex gap-2">{!! \App\Support\Icon::svg('clock', 'w-4 h-4 mt-0.5 shrink-0 text-caramel') !!}<span>{{ $store['hours'] }}</span></div> @endif
            @if ($store['phone']) <div class="flex gap-2">{!! \App\Support\Icon::svg('phone', 'w-4 h-4 mt-0.5 shrink-0 text-caramel') !!}<span>{{ $store['phone'] }}</span></div> @endif
        </div>
        <div class="text-caramel text-xs space-y-1.5">
            <div><a href="{{ route('privacy') }}" class="underline">Kebijakan privasi</a></div>
        </div>
    </div>
</footer>
    <script defer src="{{ asset('js/ovi-picker.js') }}?v={{ @filemtime(public_path('js/ovi-picker.js')) }}"></script>
    <script defer src="{{ asset('js/ovi-dialog.js') }}?v={{ @filemtime(public_path('js/ovi-dialog.js')) }}"></script>
</body>
</html>
