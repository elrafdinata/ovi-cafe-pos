<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'OVI CAFE POS')</title>
    <style>[x-cloak]{display:none !important}</style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                colors: {
                    espresso: '#4B2E20', deep: '#2A1810', cream: '#F5EBDD',
                    caramel: '#C68E3F', warm: '#FFFBF5'
                }
            } }
        }
    </script>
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
</head>
<body class="bg-warm text-deep font-sans min-h-screen pb-24">

@php
    $user = auth()->user();
    $menu = [
        ['dashboard', 'Beranda',   '🏠', fn () => $user->can_do('dashboard.view')],
        ['pos',       'Kasir',     '🧾', fn () => $user->can_do('pos.use')],
        ['orders',    'Pesanan',   '📋', fn () => $user->can_do('orders.view')],
        ['products',  'Produk',    '☕', fn () => $user->can_do('products.view')],
        ['tables',    'Meja',      '🪑', fn () => $user->can_do('tables.view')],
        ['inventory', 'Stok',      '📦', fn () => $user->can_do('inventory.view')],
        ['shifts',    'Kas',       '💵', fn () => $user->can_do('cash_shift.open')],
        ['reports',   'Laporan',   '📊', fn () => $user->can_do('reports.sales.view')],
        ['finance',   'Keuangan',  '💰', fn () => $user->isOwner()],
        ['staff',     'Karyawan',  '👥', fn () => $user->isOwner()],
        ['settings',  'Pengaturan','⚙️', fn () => $user->isOwner()],
    ];
@endphp

<header class="bg-espresso text-cream sticky top-0 z-20" style="padding-top: env(safe-area-inset-top)">
    <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
        <div>
            <div class="font-bold text-lg leading-tight">{{ \App\Models\Setting::get('store_name', 'OVI CAFE') }}</div>
            <div class="text-xs text-caramel">
                {{ $user->name }} · {{ $user->isOwner() ? 'Owner' : 'Karyawan' }}
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('account') }}" class="text-cream text-sm px-3 py-2 rounded-lg border border-caramel">Akun</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="bg-deep hover:bg-black text-cream text-sm px-3 py-2 rounded-lg">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-5">
    @if (session('success'))
        <div class="mb-4 bg-green-100 text-green-800 text-sm rounded-lg p-3">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 bg-red-100 text-red-800 text-sm rounded-lg p-3">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 bg-red-100 text-red-800 text-sm rounded-lg p-3">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>

<nav class="fixed bottom-0 inset-x-0 bg-white border-t border-cream z-20" style="padding-bottom: env(safe-area-inset-bottom)">
    <div class="max-w-5xl mx-auto flex overflow-x-auto">
        @foreach ($menu as [$route, $label, $icon, $allowed])
            @if ($allowed() && Route::has($route))
                @php $active = request()->routeIs($route, $route . '.*'); @endphp
                <a href="{{ route($route) }}"
                   class="flex-1 min-w-[72px] text-center py-2 text-xs {{ $active ? 'text-caramel font-semibold' : 'text-espresso' }}">
                    <div class="text-xl">{{ $icon }}</div>
                    {{ $label }}
                </a>
            @endif
        @endforeach
    </div>
</nav>

</body>
</html>
