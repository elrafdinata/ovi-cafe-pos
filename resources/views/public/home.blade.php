@extends('layouts.public')
@section('title', \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
@php $store = \App\Support\Store::info(); @endphp

<section class="relative overflow-hidden rounded-3xl text-cream px-6 py-12 sm:py-16 text-center mb-6"
         style="background: radial-gradient(600px 300px at 80% 0%, rgba(198,142,63,.45), transparent 60%), linear-gradient(145deg,#4B2E20,#2A1810);">
    <div class="absolute inset-0 opacity-60" style="background-image: radial-gradient(rgba(245,235,221,.08) 1px, transparent 1px); background-size: 20px 20px;"></div>
    <div class="relative">
        <div class="mx-auto w-20 h-20 rounded-3xl flex items-center justify-center text-deep shadow-2xl" style="background: linear-gradient(135deg,#E3B572,#C68E3F)">
            {!! \App\Support\Icon::svg('cup', 'w-11 h-11') !!}
        </div>
        <h1 class="mt-5 text-4xl sm:text-5xl font-extrabold tracking-tight">{{ $store['name'] }}</h1>
        <p class="text-caramel mt-2">Pesan dari meja atau dari rumah — cepat, tanpa antre.</p>

        <div class="mt-7 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('menu') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-2xl text-white font-bold shadow-xl active:scale-[.98] transition"
               style="background: linear-gradient(135deg,#D6A154,#B9802F)">Lihat menu &amp; pesan</a>
            <a href="{{ route('track') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-2xl bg-white/10 text-cream font-semibold border border-white/20 hover:bg-white/15 transition">Lacak pesanan</a>
        </div>

        @unless ($open)
            <p class="mt-5 inline-block text-sm bg-black/30 rounded-xl px-4 py-2">Pemesanan online sedang ditutup. Menu tetap bisa dilihat.</p>
        @endunless
    </div>
</section>

<section class="grid sm:grid-cols-3 gap-4 mb-6">
    @foreach ([
        ['1', 'Pilih menu', 'Telusuri menu, pilih varian dan topping sesuai selera.'],
        ['2', 'Kirim pesanan', 'Isi nama dan nomor HP, lalu kirim. Kafe akan mengonfirmasi.'],
        ['3', 'Nikmati', 'Pantau status pesanan kapan saja lewat halaman Lacak.'],
    ] as [$n, $t, $d])
        <div class="bg-white border border-cream rounded-2xl p-5 shadow-sm">
            <div class="w-9 h-9 rounded-xl bg-cream text-espresso font-extrabold flex items-center justify-center">{{ $n }}</div>
            <div class="font-bold mt-3">{{ $t }}</div>
            <p class="text-sm text-espresso/70 mt-1">{{ $d }}</p>
        </div>
    @endforeach
</section>

<section class="grid sm:grid-cols-3 gap-4">
    <div class="bg-white border border-cream rounded-2xl p-5">
        <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('pin', 'w-5 h-5 text-caramel') !!} Lokasi</div>
        <div class="text-sm text-espresso/75 mt-2">{{ $store['address'] ?: 'Alamat akan segera diumumkan.' }}</div>
    </div>
    <div class="bg-white border border-cream rounded-2xl p-5">
        <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('clock', 'w-5 h-5 text-caramel') !!} Jam buka</div>
        <div class="text-sm text-espresso/75 mt-2">{{ $store['hours'] ?: 'Jam buka akan segera diumumkan.' }}</div>
    </div>
    <div class="bg-white border border-cream rounded-2xl p-5">
        <div class="flex items-center gap-2 font-semibold text-espresso">{!! \App\Support\Icon::svg('phone', 'w-5 h-5 text-caramel') !!} Hubungi kami</div>
        <div class="text-sm text-espresso/75 mt-2">
            @if ($store['phone']) <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}" class="underline">{{ $store['phone'] }}</a> @else Segera diumumkan. @endif
            @if ($store['wa']) <br><a href="{{ $store['wa'] }}" class="underline">Chat WhatsApp</a> @endif
        </div>
    </div>
</section>
@endsection
