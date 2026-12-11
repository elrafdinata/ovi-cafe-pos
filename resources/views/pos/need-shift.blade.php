@extends('layouts.app')
@section('title', 'Kasir — OVI CAFE POS')

@section('content')
<div class="max-w-md mx-auto mt-6 bg-white border border-cream rounded-2xl p-6 text-center">
    <div class="mx-auto w-14 h-14 rounded-full bg-caramel/15 text-caramel flex items-center justify-center mb-3">{!! \App\Support\Icon::svg('cash', 'w-7 h-7') !!}</div>
    <h2 class="text-lg font-bold mb-1">Buka shift dulu</h2>
    <p class="text-sm text-espresso/70 mb-4">Transaksi di kasir hanya bisa dicatat setelah shift dibuka, supaya uang di laci tercatat dengan benar.</p>
    @if ($canOpen)
        <a href="{{ route('shifts') }}" class="block w-full rounded-xl bg-espresso text-cream font-semibold py-3">Buka shift sekarang</a>
    @else
        <p class="text-sm rounded-xl bg-cream/60 px-3 py-3">Minta Owner atau karyawan yang berwenang untuk membuka shift.</p>
    @endif
</div>
@endsection
