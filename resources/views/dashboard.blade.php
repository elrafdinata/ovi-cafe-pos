@extends('layouts.app')
@section('title', 'Beranda — OVI CAFE POS')

@section('content')
    <h2 class="text-xl font-bold mb-4">Halo, {{ auth()->user()->name }} 👋</h2>

    @if ($pendingCount > 0)
        <a href="{{ route('orders') }}" class="block mb-4 bg-red-100 text-red-800 text-sm rounded-lg p-3 font-semibold">
            🔔 {{ $pendingCount }} pesanan online menunggu konfirmasi — ketuk untuk melihat
        </a>
    @endif

    @if ($lowStock > 0 && auth()->user()->can_do('inventory.view'))
        <a href="{{ route('inventory') }}" class="block mb-4 bg-orange-100 text-orange-900 text-sm rounded-lg p-3 font-semibold">
            ⚠ {{ $lowStock }} bahan stoknya menipis — ketuk untuk melihat
        </a>
    @endif

    @if (auth()->user()->can_do('cash_shift.open'))
        <a href="{{ route('shifts') }}" class="block mb-4 rounded-lg p-3 text-sm {{ $shift ? 'bg-green-100 text-green-900' : 'bg-cream text-espresso' }}">
            @if ($shift)
                💵 Shift terbuka sejak <b>{{ $shift->opened_at->format('d/m H:i') }}</b> — ketuk untuk melihat kas
            @else
                💵 Belum ada shift terbuka — <b>ketuk untuk membuka shift</b>
            @endif
        </a>
    @endif

    @if (auth()->user()->isOwner() && (! $lastBackup || $lastBackup->created_at->lt(now()->subDays(7))))
        <a href="{{ route('backup') }}" class="block mb-4 bg-yellow-100 text-yellow-900 text-sm rounded-lg p-3">
            💾 {{ $lastBackup ? 'Backup terakhir ' . $lastBackup->created_at->diffForHumans() . '.' : 'Belum pernah backup database.' }}
            <b>Ketuk untuk membuat backup.</b>
        </a>
    @endif

    @if ($weakPassword)
        <a href="{{ route('account') }}" class="block mb-4 bg-yellow-100 text-yellow-900 text-sm rounded-lg p-3">
            ⚠ Anda masih memakai password bawaan. <b>Ketuk di sini untuk menggantinya.</b>
        </a>
    @endif

    <div class="grid grid-cols-2 gap-3 mb-6">
        <div class="bg-cream rounded-xl p-4 col-span-2">
            <div class="text-xs text-espresso">Penjualan hari ini (lunas)</div>
            <div class="text-2xl font-bold text-espresso">Rp {{ number_format($salesToday, 0, ',', '.') }}</div>
        </div>
        <div class="bg-cream rounded-xl p-4">
            <div class="text-xs text-espresso">Jumlah pesanan</div>
            <div class="text-2xl font-bold text-espresso">{{ $ordersToday }}</div>
        </div>
        <div class="bg-cream rounded-xl p-4">
            <div class="text-xs text-espresso">Pesanan aktif</div>
            <div class="text-2xl font-bold text-espresso">{{ $activeOrders }}</div>
        </div>
    </div>

    @if ($unpaidToday > 0)
        <div class="bg-white border border-cream rounded-xl p-4 text-sm text-espresso">
            Belum dibayar hari ini: <b>Rp {{ number_format($unpaidToday, 0, ',', '.') }}</b>
        </div>
    @endif
@endsection
