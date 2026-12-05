@extends('layouts.public')
@section('title', \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
@php $store = \App\Support\Store::info(); @endphp
<section class="bg-espresso text-cream rounded-2xl p-8 text-center mb-6">
    <div class="text-5xl mb-2">☕</div>
    <h1 class="text-3xl font-bold">{{ $store['name'] }}</h1>
    <p class="text-caramel mt-1">Pesan dari meja atau dari rumah</p>
    <a href="{{ route('menu') }}" class="inline-block mt-5 bg-caramel text-white font-semibold px-8 py-3 rounded-xl">Lihat menu &amp; pesan</a>
    @unless ($open)
        <p class="mt-3 text-sm bg-deep rounded-lg p-2">Pemesanan online sedang ditutup.</p>
    @endunless
</section>

<section class="grid sm:grid-cols-2 gap-4">
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold mb-1">📍 Lokasi</div>
        <div class="text-sm text-espresso">{{ $store['address'] ?: 'Alamat akan segera diumumkan.' }}</div>
    </div>
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold mb-1">🕒 Jam buka</div>
        <div class="text-sm text-espresso">{{ $store['hours'] ?: 'Jam buka akan segera diumumkan.' }}</div>
    </div>
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold mb-1">📞 Hubungi kami</div>
        <div class="text-sm text-espresso">
            @if ($store['phone']) <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="underline">{{ $store['phone'] }}</a> @else Segera diumumkan. @endif
            @if ($store['wa']) <br><a href="{{ $store['wa'] }}" class="underline">Chat WhatsApp</a> @endif
        </div>
    </div>
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold mb-1">🔎 Sudah memesan?</div>
        <a href="{{ route('track') }}" class="text-sm underline text-espresso">Lacak pesanan Anda</a>
    </div>
</section>
@endsection
