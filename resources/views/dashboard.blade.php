@extends('layouts.app')
@section('title', 'Beranda — OVI CAFE POS')

@section('content')
@php
    $rp   = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $user = auth()->user();
    $h    = now()->hour;
    $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
    $first = explode(' ', $user->name)[0];
    $max   = max(1, (int) $week->max('total'));
    $weekTotal = (int) $week->sum('total');

    $quick = [
        ['pos',       'Kasir',    'pos',     fn () => $user->can_do('pos.use')],
        ['orders',    'Pesanan',  'orders',  fn () => $user->can_do('orders.view')],
        ['products',  'Produk',   'product', fn () => $user->can_do('products.view')],
        ['tables',    'Meja',     'table',   fn () => $user->can_do('tables.view')],
        ['inventory', 'Stok',     'stock',   fn () => $user->can_do('inventory.view')],
        ['shifts',    'Kas',      'cash',    fn () => $user->can_do('cash_shift.open')],
        ['reports',   'Laporan',  'report',  fn () => $user->can_do('reports.sales.view')],
        ['finance',   'Keuangan', 'finance', fn () => $user->isOwner()],
    ];
    $quick = collect($quick)->filter(fn ($q) => $q[3]() && Route::has($q[0]))->values();
@endphp

{{-- Sambutan + angka utama --}}
<section class="relative overflow-hidden rounded-3xl text-cream p-5 sm:p-6 mb-4"
         style="background: radial-gradient(500px 240px at 90% -10%, rgba(198,142,63,.5), transparent 60%), linear-gradient(145deg,#4B2E20,#2A1810);">
    <div class="text-sm text-cream/70">{{ $greet }},</div>
    <div class="text-2xl font-extrabold tracking-tight">{{ $first }} 👋</div>

    <div class="mt-5">
        <div class="text-xs uppercase tracking-widest text-caramel">Penjualan hari ini (lunas)</div>
        <div class="text-4xl sm:text-5xl font-extrabold tracking-tight mt-1">{{ $rp($salesToday) }}</div>
    </div>

    <div class="grid grid-cols-3 gap-2 mt-5">
        <div class="bg-white/10 rounded-2xl px-3 py-2.5">
            <div class="text-[11px] text-cream/65">Pesanan</div>
            <div class="text-xl font-bold">{{ $ordersToday }}</div>
        </div>
        <div class="bg-white/10 rounded-2xl px-3 py-2.5">
            <div class="text-[11px] text-cream/65">Sedang aktif</div>
            <div class="text-xl font-bold">{{ $activeOrders }}</div>
        </div>
        <div class="bg-white/10 rounded-2xl px-3 py-2.5">
            <div class="text-[11px] text-cream/65">Belum dibayar</div>
            <div class="text-base sm:text-xl font-bold leading-7">{{ $unpaidToday > 0 ? $rp($unpaidToday) : '—' }}</div>
        </div>
    </div>
</section>

{{-- Pemberitahuan --}}
@php
    $alerts = [];
    if ($pendingCount > 0) {
        $alerts[] = ['bell', 'bg-red-50 text-red-800 border-red-200', $pendingCount . ' pesanan online menunggu konfirmasi', route('orders'), 'Lihat'];
    }
    if ($lowStock > 0 && $user->can_do('inventory.view')) {
        $alerts[] = ['alert', 'bg-orange-50 text-orange-900 border-orange-200', $lowStock . ' bahan stoknya menipis', route('inventory'), 'Lihat'];
    }
    if ($user->can_do('cash_shift.open')) {
        $alerts[] = $shift
            ? ['cash', 'bg-green-50 text-green-900 border-green-200', 'Shift terbuka sejak ' . $shift->opened_at->format('d/m H:i'), route('shifts'), 'Kas']
            : ['cash', 'bg-cream text-espresso border-espresso/10', 'Belum ada shift terbuka', route('shifts'), 'Buka shift'];
    }
    if ($user->isOwner() && (! $lastBackup || $lastBackup->created_at->lt(now()->subDays(7)))) {
        $alerts[] = ['save', 'bg-yellow-50 text-yellow-900 border-yellow-200', $lastBackup ? 'Backup terakhir ' . $lastBackup->created_at->diffForHumans() : 'Belum pernah backup database', route('backup'), 'Backup'];
    }
    if ($weakPassword) {
        $alerts[] = ['lock', 'bg-yellow-50 text-yellow-900 border-yellow-200', 'Anda masih memakai password bawaan', route('account'), 'Ganti'];
    }
@endphp
@if (count($alerts))
    <section class="space-y-2 mb-4">
        @foreach ($alerts as [$ico, $cls, $text, $url, $cta])
            <a href="{{ $url }}" class="flex items-center gap-3 border rounded-2xl px-4 py-3 text-sm {{ $cls }}">
                {!! \App\Support\Icon::svg($ico, 'w-5 h-5 shrink-0') !!}
                <span class="flex-1 font-medium">{{ $text }}</span>
                <span class="text-xs font-bold underline shrink-0">{{ $cta }}</span>
            </a>
        @endforeach
    </section>
@endif

{{-- Akses cepat --}}
@if ($quick->count())
    <section class="mb-4">
        <div class="text-sm font-bold mb-2 px-1">Akses cepat</div>
        <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
            @foreach ($quick as [$route, $label, $ico])
                <a href="{{ route($route) }}" class="flex flex-col items-center gap-1.5 bg-white border border-cream rounded-2xl py-3 shadow-sm active:scale-95 transition">
                    <span class="w-11 h-11 rounded-xl bg-cream text-espresso flex items-center justify-center">{!! \App\Support\Icon::svg($ico, 'w-6 h-6') !!}</span>
                    <span class="text-[11px] font-semibold">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- Grafik 7 hari + Pesanan aktif berdampingan (Langkah 13d) --}}
@php $showActive = $user->can_do('orders.view') && Route::has('orders'); @endphp
<div class="d13-split {{ $showActive ? '' : 'is-solo' }}">
<section class="d13-panel">
    <div class="flex items-end justify-between mb-4">
        <div>
            <div class="font-bold">Penjualan 7 hari terakhir</div>
            <div class="text-xs text-espresso/60">Pesanan lunas · total {{ $rp($weekTotal) }}</div>
        </div>
    </div>
    <div class="d13-chart flex items-end justify-between gap-2">
        @foreach ($week as $d)
            @php $pct = $d['total'] > 0 ? max(8, round($d['total'] / $max * 100)) : 3; @endphp
            <div class="flex-1 flex flex-col items-center justify-end h-full gap-1 min-w-0">
                <div class="text-[10px] font-semibold text-espresso/70 h-4 truncate">{{ $d['total'] > 0 ? number_format($d['total'] / 1000, $d['total'] >= 100000 ? 0 : 1, ',', '.') . 'k' : '' }}</div>
                <div class="w-full rounded-t-lg {{ $d['today'] ? '' : 'opacity-70' }}"
                     style="height: {{ $pct }}%; background: {{ $d['today'] ? 'linear-gradient(180deg,#D6A154,#B9802F)' : 'linear-gradient(180deg,#8B6A55,#5B3B2A)' }}"></div>
            </div>
        @endforeach
    </div>
    <div class="flex justify-between gap-2 mt-2">
        @foreach ($week as $d)
            <div class="flex-1 text-center text-[10px] min-w-0 {{ $d['today'] ? 'font-bold text-caramel' : 'text-espresso/60' }}">{{ $d['label'] }}<br>{{ $d['date'] }}</div>
        @endforeach
    </div>
</section>

@if ($showActive)
<section class="d13-panel">
    <div class="d13-panel-head">
        <div>
            <div class="font-bold">Pesanan aktif</div>
            <div class="text-xs text-espresso/60">{{ $activeOrders }} pesanan berjalan</div>
        </div>
        <a href="{{ route('orders') }}" class="d13-link">Semua</a>
    </div>
    @forelse ($activeList as $o)
        <a href="{{ route('orders.show', $o) }}" class="d13-row">
            <span class="d13-row-top">
                <b class="d13-num">{{ $o->order_number }}</b>
                <b class="d13-amt">{{ $rp($o->total) }}</b>
            </span>
            <span class="d13-where">{{ $o->table ? (str_starts_with(strtolower($o->table->label), 'meja') ? '' : 'Meja ') . $o->table->label : \App\Support\Label::service($o->service_type) }}{{ $o->customer_name ? ' · ' . $o->customer_name : '' }}</span>
            <span class="d13-chips">
                <span class="d13-chip {{ \App\Support\Label::statusClass($o->status) }}">{{ \App\Support\Label::status($o->status) }}</span>
                <span class="d13-chip {{ \App\Support\Label::paymentClass($o->payment_status) }}">{{ \App\Support\Label::payment($o->payment_status) }}</span>
            </span>
        </a>
    @empty
        <div class="d13-empty">Tidak ada pesanan aktif.</div>
    @endforelse
    @if ($activeOrders > $activeList->count())
        <a href="{{ route('orders') }}" class="d13-more">+ {{ $activeOrders - $activeList->count() }} pesanan lainnya</a>
    @endif
</section>
@endif
</div>
@endsection
