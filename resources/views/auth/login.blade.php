<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2A1810">
    <title>Masuk — OVI CAFE POS</title>
    <style>[x-cloak]{display:none !important}</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
    <style>
        @keyframes rise { from { opacity:0; transform: translateY(14px) } to { opacity:1; transform:none } }
        .rise { animation: rise .45s cubic-bezier(.2,.8,.2,1) both; }
        .grain { background-image: radial-gradient(rgba(245,235,221,.07) 1px, transparent 1px); background-size: 18px 18px; }
        input { font-variant-numeric: tabular-nums; }
        html, body, * { scrollbar-width: none; -ms-overflow-style: none; }
        *::-webkit-scrollbar { display: none; width: 0; height: 0; }
    </style>
</head>
<body class="font-sans min-h-screen text-deep bg-deep"
      style="background-image: radial-gradient(900px 500px at 85% -10%, rgba(198,142,63,.35), transparent 60%), radial-gradient(700px 500px at -10% 110%, rgba(198,142,63,.18), transparent 60%);">
<a href="{{ route('home') }}" onclick="if (window.history.length > 1 && document.referrer) { window.history.back(); return false; }" class="fixed z-10 left-4 flex items-center gap-1.5 h-10 px-3 rounded-xl bg-white/10 text-cream text-sm font-semibold" style="top: calc(1rem + env(safe-area-inset-top))" aria-label="Kembali">{!! \App\Support\Icon::svg('back', 'w-5 h-5') !!} Kembali</a>
<div class="grain min-h-screen flex items-center justify-center px-4 py-10" style="padding-bottom: calc(2.5rem + env(safe-area-inset-bottom))">
    <div class="w-full max-w-sm rise">

        <div class="text-center mb-7">
            <div class="mx-auto w-16 h-16 rounded-2xl flex items-center justify-center text-deep shadow-2xl"
                 style="background: linear-gradient(135deg,#E3B572,#C68E3F)">
                {!! \App\Support\Icon::svg('cup', 'w-9 h-9') !!}
            </div>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-cream">{{ \App\Models\Setting::get('store_name', 'OVI CAFE') }}</h1>
            <p class="text-caramel text-xs tracking-[.4em] mt-1">POINT OF SALE</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" x-data="{ show: false, busy: false }" x-on:submit="busy = true"
              class="bg-warm rounded-3xl p-6 shadow-2xl space-y-4">
            @csrf

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-2xl p-3">{{ $errors->first() }}</div>
            @endif

            <div>
                <label class="block text-sm font-semibold mb-1.5" for="email">Email</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-espresso/45">{!! \App\Support\Icon::svg('mail', 'w-5 h-5') !!}</span>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                           class="w-full h-12 rounded-xl border border-espresso/15 bg-white pl-11 pr-3 outline-none focus:border-caramel focus:ring-4 focus:ring-caramel/25 transition">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" for="password">Password</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-espresso/45">{!! \App\Support\Icon::svg('lock', 'w-5 h-5') !!}</span>
                    <input id="password" name="password" required autocomplete="current-password" x-bind:type="show ? 'text' : 'password'" type="password"
                           class="w-full h-12 rounded-xl border border-espresso/15 bg-white pl-11 pr-12 outline-none focus:border-caramel focus:ring-4 focus:ring-caramel/25 transition">
                    <button type="button" x-on:click="show = !show" class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-espresso/55 hover:bg-cream flex items-center justify-center" aria-label="Tampilkan password">
                        {!! \App\Support\Icon::svg('eye', 'w-5 h-5') !!}
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-espresso/80 select-none">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded accent-[#C68E3F]"> Ingat saya di perangkat ini
            </label>

            <button type="submit" x-bind:disabled="busy"
                    class="w-full h-12 rounded-xl text-white font-bold tracking-wide shadow-lg active:scale-[.98] transition disabled:opacity-70"
                    style="background: linear-gradient(135deg,#D6A154,#B9802F)">
                <span x-show="!busy">Masuk</span><span x-show="busy" x-cloak>Memeriksa…</span>
            </button>
        </form>

        <p class="text-center text-cream/45 text-xs mt-6">Khusus staf kafe. Pelanggan dapat memesan lewat <a href="{{ route('home') }}" class="underline text-cream/70">halaman pemesanan</a>.</p>
    </div>
</div>
</body>
</html>
