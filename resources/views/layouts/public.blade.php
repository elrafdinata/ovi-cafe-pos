<!DOCTYPE html>
<html lang="id">
@php $store = \App\Support\Store::info(); @endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $store['name'])</title>
    <style>[x-cloak]{display:none !important}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                colors: { espresso: '#4B2E20', deep: '#2A1810', cream: '#F5EBDD', caramel: '#C68E3F', warm: '#FFFBF5' }
            } }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-warm text-deep font-sans min-h-screen flex flex-col">

<header class="bg-espresso text-cream sticky top-0 z-20" style="padding-top: env(safe-area-inset-top)">
    <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
        <a href="{{ route('home') }}" class="font-bold text-lg">☕ {{ $store['name'] }}</a>
        <nav class="flex gap-4 text-sm">
            <a href="{{ route('menu') }}" class="hover:text-caramel">Menu</a>
            <a href="{{ route('track') }}" class="hover:text-caramel">Lacak pesanan</a>
        </nav>
    </div>
</header>

<main class="flex-1 w-full max-w-5xl mx-auto px-4 py-5">
    @yield('content')
</main>

<footer class="bg-deep text-cream text-sm mt-8" style="padding-bottom: env(safe-area-inset-bottom)">
    <div class="max-w-5xl mx-auto px-4 py-6 space-y-1">
        <div class="font-semibold">{{ $store['name'] }}</div>
        @if ($store['address']) <div>{{ $store['address'] }}</div> @endif
        @if ($store['hours']) <div>Jam buka: {{ $store['hours'] }}</div> @endif
        @if ($store['phone']) <div>Telepon: {{ $store['phone'] }}</div> @endif
        <div class="pt-2 text-caramel">
            <a href="{{ route('privacy') }}" class="underline">Kebijakan privasi</a> ·
            <a href="{{ route('login') }}" class="underline">Masuk staf</a>
        </div>
    </div>
</footer>
</body>
</html>
