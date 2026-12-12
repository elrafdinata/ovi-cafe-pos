<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4B2E20">
    <title>@yield('title', 'OVI CAFE POS')</title>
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
    <script defer src="{{ asset('js/alpine.min.js') }}?v=3.14.9"></script>
    <script>
    // Jembatan ke aplikasi HP (Flutter). Di browser komputer jembatan ini tidak ada.
    (function () {
        var pending = {}, seq = 0;
        window.__oviPrinterReply = function (id, payload) {
            var p = pending[id];
            if (p) { delete pending[id]; p(payload); }
        };
        function has() { return !!(window.OviPrinter && window.OviPrinter.postMessage); }
        window.OviPrint = {
            hasBridge: has,
            call: function (action, params) {
                return new Promise(function (resolve) {
                    if (!has()) { resolve({ ok: false, error: 'no_bridge', message: 'Fitur cetak hanya tersedia di aplikasi HP.' }); return; }
                    var id = ++seq;
                    pending[id] = resolve;
                    var msg = Object.assign({ id: id, action: action }, params || {});
                    window.OviPrinter.postMessage(JSON.stringify(msg));
                    setTimeout(function () {
                        if (pending[id]) { delete pending[id]; resolve({ ok: false, error: 'timeout', message: 'Printer tidak merespons. Coba lagi.' }); }
                    }, 30000);
                });
            }
        };
    })();
    </script>
    <script src="{{ asset('js/ovi-fast.js') }}?v={{ @filemtime(public_path('js/ovi-fast.js')) }}"></script>
    <script src="{{ asset('js/ovi-nav.js') }}?v={{ @filemtime(public_path('js/ovi-nav.js')) }}"></script>
</head>
<body class="bg-warm text-deep font-sans min-h-screen" x-data="{ moreOpen: false }">

@php
    $user = auth()->user();
    $storeName = \App\Models\Setting::get('store_name', 'OVI CAFE');
    $bellCount = \App\Services\StaffNotices::urgentCount(\App\Services\StaffNotices::for($user));
    $pendingBadge = $user->can_do('orders.view') ? \App\Models\Order::where('status', 'PENDING')->count() : 0;

    $items = [
        ['dashboard', 'Beranda',    'home',     'Operasional', fn () => $user->can_do('dashboard.view')],
        ['pos',       'Kasir',      'pos',      'Operasional', fn () => $user->can_do('pos.use')],
        ['orders',    'Pesanan',    'orders',   'Operasional', fn () => $user->can_do('orders.view')],
        ['tables',    'Meja',       'table',    'Operasional', fn () => $user->can_do('tables.view')],
        ['shifts',    'Kas',        'cash',     'Operasional', fn () => $user->can_do('cash_shift.open')],
        ['products',  'Produk',     'product',  'Katalog',     fn () => $user->can_do('products.view')],
        ['inventory', 'Stok',       'stock',    'Katalog',     fn () => $user->can_do('inventory.view')],
        ['reports',   'Laporan',    'report',   'Bisnis',      fn () => $user->can_do('reports.sales.view')],
        ['finance',   'Keuangan',   'finance',  'Bisnis',      fn () => $user->isOwner()],
        ['staff',     'Karyawan',   'staff',    'Admin',       fn () => $user->isOwner()],
        ['settings',  'Pengaturan', 'settings', 'Admin',       fn () => $user->isOwner()],
    ];

    $visible = collect($items)->filter(fn ($i) => $i[4]() && Route::has($i[0]))->values();
    $primaryKeys = ['dashboard', 'pos', 'orders'];
    $primary = $visible->filter(fn ($i) => in_array($i[0], $primaryKeys, true))->values();
    $more = $visible->reject(fn ($i) => in_array($i[0], $primaryKeys, true))->values();
    $groups = $visible->groupBy(3);
    $isActive = fn ($r) => request()->routeIs($r, $r . '.*');
    // Langkah 13b: di tablet/laptop (ada menu samping) tombol Kembali disembunyikan HANYA di halaman tingkat atas
    $isTopLevel = $visible->contains(fn ($i) => request()->routeIs($i[0]));
    $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    $icon = fn ($n, $c = 'w-5 h-5') => \App\Support\Icon::svg($n, $c);
@endphp

{{-- ================= Sidebar (tablet / laptop) ================= --}}
<aside class="ovi-sidebar hidden md:flex fixed inset-y-0 left-0 z-30 w-20 xl:w-64 flex-col text-cream">
    <div class="h-[60px] shrink-0 flex items-center justify-center xl:justify-start gap-3 xl:px-5 border-b border-white/10">
        <img src="{{ asset('img/logo-putih.png') }}" alt="{{ $storeName }}" class="w-11 h-11 shrink-0">
        <div class="hidden xl:block min-w-0">
            <div class="font-bold truncate leading-tight">{{ $storeName }}</div>
            <div class="text-[10px] tracking-[.3em] text-caramel">POS</div>
        </div>
    </div>

    <nav class="ovi-sidenav flex-1 overflow-y-auto py-4 px-2 xl:px-3 space-y-5">
        @foreach ($groups as $gname => $list)
            <div>
                <div class="hidden xl:block px-3 mb-1.5 text-[10px] uppercase tracking-[.2em] text-cream/40">{{ $gname }}</div>
                <div class="space-y-1">
                    @foreach ($list as [$route, $label, $ico])
                        <a href="{{ route($route) }}" title="{{ $label }}"
                           class="ovi-navlink {{ $isActive($route) ? 'is-active' : 'text-cream/75' }} relative flex items-center justify-center xl:justify-start gap-3 rounded-xl px-3 py-2.5 text-sm font-medium">
                            {!! $icon($ico, 'w-5 h-5 shrink-0') !!}
                            <span class="ovi-navtext hidden xl:inline">{{ $label }}</span>
                            @if ($route === 'orders' && $pendingBadge > 0)
                                <span class="ovi-badge absolute top-1 right-2 xl:static xl:ml-auto bg-red-500 text-white font-bold rounded-full text-center">{{ $pendingBadge }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/10 p-2 xl:p-3">
        <a href="{{ route('account') }}" title="Akun saya" class="ovi-navlink flex items-center justify-center xl:justify-start gap-3 rounded-xl px-2 py-2 text-cream/80">
            <span class="w-9 h-9 rounded-full bg-caramel/90 text-deep font-bold flex items-center justify-center shrink-0">{{ $initial }}</span>
            <span class="hidden xl:block min-w-0 text-left">
                <span class="block text-sm font-semibold truncate text-cream">{{ $user->name }}</span>
                <span class="block text-[11px] text-cream/50">{{ $user->isOwner() ? 'Owner' : 'Karyawan' }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button title="Keluar" class="ovi-plain w-full flex items-center justify-center xl:justify-start gap-3 rounded-xl px-3 py-2.5 text-sm text-cream/60 hover:text-cream hover:bg-white/5">
                {!! $icon('logout', 'w-5 h-5 shrink-0') !!}<span class="ovi-navtext hidden xl:inline">Keluar</span>
            </button>
        </form>
    </div>
</aside>

<div class="md:pl-20 xl:pl-64 min-h-screen flex flex-col">

    {{-- ================= Bilah atas ================= --}}
    <header class="ovi-topbar sticky top-0 z-30 flex items-center gap-3 px-4">
        @if (request()->routeIs('dashboard'))
            <img src="{{ asset('img/logo-hitam.png') }}" alt="{{ $storeName }}" class="md:hidden w-10 h-10 shrink-0">
        @else
            <a href="{{ route('dashboard') }}" onclick="return window.oviBack ? window.oviBack() : true;" class="ovi-back {{ $isTopLevel ? 'ovi-back-top' : '' }}" aria-label="Kembali">{!! $icon('back', 'w-5 h-5') !!}<span class="ovi-back-text">Kembali</span></a>
        @endif
        <div class="min-w-0 flex-1">
            <div class="font-bold leading-tight truncate md:hidden">{{ $storeName }}</div>
            <div class="hidden md:block font-semibold leading-tight truncate">Halo, {{ explode(' ', $user->name)[0] }} 👋</div>
            <div class="text-[11px] text-espresso/60 leading-tight">{{ now()->translatedFormat('l, d F Y') }}</div>
        </div>

        <a href="{{ route('notifications') }}" aria-label="Pemberitahuan"
           class="relative w-10 h-10 rounded-xl flex items-center justify-center {{ $bellCount > 0 ? 'bg-red-50 text-red-600' : 'bg-cream text-espresso' }}">
            {!! $icon('bell', 'w-5 h-5') !!}
            @if ($bellCount > 0)
                <span class="ovi-badge absolute -top-1 -right-1 bg-red-500 text-white font-bold rounded-full text-center">{{ $bellCount }}</span>
            @endif
        </a>

        <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
            <button type="button" x-on:click="open = !open"
                    class="ovi-plain w-10 h-10 rounded-full bg-espresso text-cream font-bold flex items-center justify-center">{{ $initial }}</button>
            <div x-show="open" x-cloak x-on:click.outside="open = false"
                 class="absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-cream shadow-xl p-2 z-40">
                <div class="px-3 py-2">
                    <div class="font-semibold truncate">{{ $user->name }}</div>
                    <div class="text-xs text-espresso/60">{{ $user->isOwner() ? 'Owner' : 'Karyawan' }} · {{ $user->email }}</div>
                </div>
                <a href="{{ route('account') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm hover:bg-cream">{!! $icon('user', 'w-4 h-4') !!} Akun &amp; password</a>
                @if ($user->can_do('orders.view'))
                    <a href="{{ route('printers') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm hover:bg-cream">{!! $icon('printer', 'w-4 h-4') !!} Atur printer</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="ovi-plain w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-red-600 hover:bg-red-50">{!! $icon('logout', 'w-4 h-4') !!} Keluar</button>
                </form>
            </div>
        </div>
    </header>

    {{-- ================= Isi halaman ================= --}}
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 py-5 pb-28 md:pb-8">
        @if ($errors->any())
            <div class="mb-4 bg-red-50 border border-red-200 text-red-800 text-sm rounded-2xl p-3">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>

{{-- ================= Toast ================= --}}
@if (session('success'))
    <div x-data="{ o: true }" x-init="setTimeout(() => o = false, 4200)" x-show="o" x-on:click="o = false"
         class="ovi-toast bg-green-600 text-white text-sm rounded-2xl px-4 py-3 flex items-start gap-2">
        <span class="mt-0.5">{!! $icon('check', 'w-5 h-5') !!}</span><span class="flex-1">{{ session('success') }}</span>
    </div>
@endif
@if (session('error'))
    <div x-data="{ o: true }" x-init="setTimeout(() => o = false, 8000)" x-show="o" x-on:click="o = false"
         class="ovi-toast bg-red-600 text-white text-sm rounded-2xl px-4 py-3 flex items-start gap-2">
        <span class="mt-0.5">{!! $icon('alert', 'w-5 h-5') !!}</span><span class="flex-1">{{ session('error') }}</span>
    </div>
@endif

{{-- ================= Bar bawah (HP) ================= --}}
<nav class="ovi-bottomnav md:hidden fixed bottom-0 inset-x-0 z-40" style="padding-bottom: env(safe-area-inset-bottom)">
    <div class="flex items-stretch justify-around px-2 py-1.5 max-w-lg mx-auto">
        @foreach ($primary as [$route, $label, $ico])
            <a href="{{ route($route) }}" class="ovi-tab {{ $isActive($route) ? 'is-active' : 'text-espresso/65' }} flex-1 flex flex-col items-center gap-0.5 text-[11px] py-0.5">
                <span class="ovi-tab-ico relative w-14 h-8 rounded-full flex items-center justify-center">
                    {!! $icon($ico, 'w-[22px] h-[22px]') !!}
                    @if ($route === 'orders' && $pendingBadge > 0)
                        <span class="ovi-badge absolute -top-1 right-1 bg-red-500 text-white font-bold rounded-full text-center">{{ $pendingBadge }}</span>
                    @endif
                </span>
                {{ $label }}
            </a>
        @endforeach
        @if ($more->count())
            <button type="button" x-on:click="moreOpen = true" class="ovi-tab ovi-plain flex-1 flex flex-col items-center gap-0.5 text-[11px] py-0.5 text-espresso/65">
                <span class="ovi-tab-ico w-14 h-8 rounded-full flex items-center justify-center">{!! $icon('more', 'w-[22px] h-[22px]') !!}</span>
                Lainnya
            </button>
        @endif
    </div>
</nav>

{{-- ================= Menu "Lainnya" (HP) ================= --}}
<div x-show="moreOpen" x-cloak class="fixed inset-0 z-50 bg-black/50 md:hidden" x-on:click.self="moreOpen = false">
    <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-3xl p-5" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom))">
        <div class="w-10 h-1 rounded-full bg-espresso/20 mx-auto mb-4"></div>
        <div class="grid grid-cols-4 gap-2">
            @foreach ($more as [$route, $label, $ico])
                <a href="{{ route($route) }}" class="flex flex-col items-center gap-1.5 py-2 rounded-2xl {{ $isActive($route) ? 'bg-cream' : '' }}">
                    <span class="w-12 h-12 rounded-2xl bg-cream text-espresso flex items-center justify-center">{!! $icon($ico, 'w-6 h-6') !!}</span>
                    <span class="text-[11px] font-medium text-center leading-tight">{{ $label }}</span>
                </a>
            @endforeach
        </div>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="{{ route('account') }}" class="flex items-center justify-center gap-2 bg-cream text-espresso rounded-2xl py-3 text-sm font-medium">{!! $icon('user', 'w-4 h-4') !!} Akun</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="ovi-plain w-full flex items-center justify-center gap-2 bg-red-50 text-red-600 rounded-2xl py-3 text-sm font-medium">{!! $icon('logout', 'w-4 h-4') !!} Keluar</button>
            </form>
        </div>
    </div>
</div>

    <script defer src="{{ asset('js/ovi-picker.js') }}?v={{ @filemtime(public_path('js/ovi-picker.js')) }}"></script>
    <script defer src="{{ asset('js/ovi-dialog.js') }}?v={{ @filemtime(public_path('js/ovi-dialog.js')) }}"></script>
    <script defer src="{{ asset('js/ovi-live.js') }}?v={{ @filemtime(public_path('js/ovi-live.js')) }}"></script>
</body>
</html>
