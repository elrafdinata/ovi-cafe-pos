@extends('layouts.app')
@section('title', 'Karyawan — OVI CAFE POS')

@section('content')
@php
    // Ringkasan izin per kelompok (supaya Owner langsung paham apa yang boleh dilakukan karyawan).
    $groupLabels = [
        'dashboard' => 'Beranda', 'pos' => 'Kasir', 'orders' => 'Pesanan', 'tables' => 'Meja',
        'products' => 'Produk', 'inventory' => 'Stok', 'purchases' => 'Pembelian',
        'reports' => 'Laporan', 'cash_shift' => 'Kas & shift',
    ];
    $activeCount = $staff->where('is_active', true)->count();
    $offCount = $staff->count() - $activeCount;
@endphp

<div class="flex items-start justify-between gap-3 mb-4">
    <div>
        <h2 class="text-xl font-bold">Karyawan</h2>
        <p class="text-xs text-espresso/70 mt-0.5">{{ $activeCount }} aktif{{ $offCount ? ' · ' . $offCount . ' nonaktif' : '' }}</p>
    </div>
    <a href="{{ route('staff.create') }}" class="shrink-0 h-11 px-4 inline-flex items-center gap-1.5 bg-caramel text-white font-semibold rounded-xl">
        <span class="text-lg leading-none">+</span> Karyawan
    </a>
</div>

<div class="grid gap-3 md:grid-cols-2">
@forelse ($staff as $u)
    @php
        $perms = \App\Support\Permissions::normalize($u->permissions ?? []);
        $groups = collect($perms)->map(fn ($p) => explode('.', $p)[0])->unique()
            ->map(fn ($g) => $groupLabels[$g] ?? null)->filter()->values();
    @endphp
    <div x-data="{ confirmOff: false }" class="bg-white border border-cream rounded-2xl p-4 shadow-sm {{ $u->is_active ? '' : 'opacity-70' }}">
        <div class="flex items-start gap-3">
            <div class="w-11 h-11 shrink-0 rounded-full {{ $u->is_active ? 'bg-espresso text-cream' : 'bg-gray-300 text-gray-600' }} font-bold flex items-center justify-center">
                {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <div class="font-semibold leading-tight truncate">{{ $u->name }}</div>
                    <span class="shrink-0 text-[11px] font-semibold rounded-full px-2.5 py-0.5 {{ $u->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <div class="text-xs text-espresso/80 truncate mt-0.5">{{ $u->email }}</div>
                @if ($u->phone)
                    <div class="text-xs text-espresso/80 mt-0.5">{{ $u->phone }}</div>
                @endif
            </div>
        </div>

        <div class="mt-3">
            <div class="text-[11px] uppercase tracking-wide text-espresso/50 mb-1.5">Bisa mengakses · {{ count($perms) }} izin</div>
            <div class="flex flex-wrap gap-1.5">
                @forelse ($groups as $g)
                    <span class="text-xs bg-cream text-espresso rounded-full px-2.5 py-1">{{ $g }}</span>
                @empty
                    <span class="text-xs text-red-700">Belum ada izin — karyawan tidak bisa membuka menu apa pun.</span>
                @endforelse
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 mt-4 text-sm font-medium">
            <a href="{{ route('staff.edit', $u) }}" class="h-11 flex items-center justify-center rounded-xl bg-cream text-espresso">Ubah</a>

            @if ($u->is_active)
                <button type="button" x-on:click="confirmOff = true"
                        class="ovi-plain h-11 flex items-center justify-center rounded-xl border border-red-200 bg-white text-red-700">Nonaktifkan</button>
            @else
                <form method="POST" action="{{ route('staff.toggle', $u) }}">
                    @csrf
                    <button class="w-full h-11 flex items-center justify-center rounded-xl bg-espresso text-cream">Aktifkan</button>
                </form>
            @endif
        </div>

        {{-- Konfirmasi nonaktifkan --}}
        <div x-show="confirmOff" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-3" x-on:keydown.escape.window="confirmOff = false">
            <div class="absolute inset-0 bg-black/40" x-on:click="confirmOff = false"></div>
            <div class="relative w-full max-w-sm bg-white rounded-2xl p-5 shadow-xl">
                <div class="font-bold text-lg">Nonaktifkan {{ $u->name }}?</div>
                <p class="text-sm text-espresso mt-1">Karyawan ini tidak bisa masuk lagi sampai Anda mengaktifkannya kembali. Data pesanannya tetap tersimpan.</p>
                <div class="grid grid-cols-2 gap-2 mt-4 text-sm font-medium">
                    <button type="button" x-on:click="confirmOff = false" class="ovi-plain h-11 rounded-xl bg-cream text-espresso">Batal</button>
                    <form method="POST" action="{{ route('staff.toggle', $u) }}">
                        @csrf
                        <button class="w-full h-11 rounded-xl bg-red-700 text-white">Ya, nonaktifkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="md:col-span-2 bg-cream rounded-2xl p-8 text-center text-espresso">
        <div class="text-4xl mb-2">👥</div>
        <div class="font-semibold">Belum ada karyawan</div>
        <p class="text-sm mt-1">Tekan "+ Karyawan" untuk membuat akun kasir pertama.</p>
    </div>
@endforelse
</div>

<p class="text-xs text-espresso/60 mt-4">Halaman ini hanya bisa dibuka Owner. Karyawan nonaktif tidak bisa masuk ke aplikasi.</p>
@endsection
