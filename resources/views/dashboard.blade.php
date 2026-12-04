@extends('layouts.app')
@section('title', 'Beranda — OVI CAFE POS')

@section('content')
    <h2 class="text-xl font-bold mb-4">Halo, {{ auth()->user()->name }} 👋</h2>

    <div class="grid grid-cols-2 gap-3 mb-6">
        <div class="bg-cream rounded-xl p-4 col-span-2">
            <div class="text-xs text-espresso">Penjualan hari ini</div>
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

    <div class="bg-white border border-cream rounded-xl p-4 text-sm text-espresso">
        Login berhasil. Menu di bagian bawah layar akan aktif satu per satu seiring fitur selesai dibangun.
    </div>
@endsection
