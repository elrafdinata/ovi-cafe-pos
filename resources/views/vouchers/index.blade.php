@extends('layouts.app')
@section('title', 'Voucher — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $today = now()->toDateString();
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Voucher &amp; promo</h2>
    <a href="{{ route('settings') }}" class="text-sm text-espresso underline">← Pengaturan</a>
</div>

<div class="bg-yellow-100 text-yellow-900 text-xs rounded-lg p-3 mb-3">
    Voucher dipakai dengan memasukkan <b>kode</b> di kasir atau di website. Satu pesanan hanya boleh satu voucher, dan voucher tidak bisa digabung dengan diskon manual.
    Kuota otomatis dikembalikan bila pesanan dibatalkan.
</div>

<form method="POST" action="{{ route('vouchers.store') }}" class="bg-cream rounded-xl p-3 mb-4 space-y-2">
    @csrf
    <div class="font-medium">Voucher baru</div>
    <div class="grid grid-cols-2 gap-2">
        <input type="text" name="code" value="{{ old('code') }}" required minlength="3" maxlength="20" placeholder="Kode (mis. HEMAT10)" class="{{ $input }} uppercase">
        <input type="text" name="name" value="{{ old('name') }}" required maxlength="80" placeholder="Nama promo" class="{{ $input }}">
        <select name="type" class="{{ $input }}">
            <option value="PERCENT" @selected(old('type') === 'PERCENT')>Potongan persen (%)</option>
            <option value="NOMINAL" @selected(old('type') === 'NOMINAL')>Potongan rupiah (Rp)</option>
        </select>
        <input type="number" name="value" value="{{ old('value') }}" required min="1" step="1" placeholder="Nilai (persen atau Rp)" class="{{ $input }}">
        <input type="number" name="min_purchase" value="{{ old('min_purchase') }}" min="0" step="1" placeholder="Minimal belanja (Rp)" class="{{ $input }}">
        <input type="number" name="max_discount" value="{{ old('max_discount') }}" min="0" step="1" placeholder="Batas potongan (Rp, untuk %)" class="{{ $input }}">
        <div><label class="text-xs text-espresso">Mulai (opsional)</label><input type="date" name="starts_on" value="{{ old('starts_on') }}" class="{{ $input }}"></div>
        <div><label class="text-xs text-espresso">Berakhir (opsional)</label><input type="date" name="ends_on" value="{{ old('ends_on') }}" class="{{ $input }}"></div>
    </div>
    <input type="number" name="usage_limit" value="{{ old('usage_limit') }}" min="1" step="1" placeholder="Kuota pemakaian (kosong = tanpa batas)" class="{{ $input }}">
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Buat voucher</button>
</form>

@forelse ($vouchers as $v)
    @php
        $expired = $v->ends_on && $today > $v->ends_on->toDateString();
        $notYet  = $v->starts_on && $today < $v->starts_on->toDateString();
        $full    = $v->usage_limit !== null && $v->used_count >= $v->usage_limit;
        $state   = ! $v->is_active ? ['Nonaktif', 'bg-gray-200 text-gray-700']
                 : ($expired ? ['Kedaluwarsa', 'bg-red-100 text-red-700']
                 : ($notYet ? ['Belum mulai', 'bg-yellow-100 text-yellow-800']
                 : ($full ? ['Kuota habis', 'bg-red-100 text-red-700'] : ['Aktif', 'bg-green-100 text-green-800'])));
    @endphp
    <div class="bg-white border border-cream rounded-xl p-3 mb-2">
        <div class="flex justify-between items-start gap-2">
            <div class="min-w-0">
                <div class="font-bold tracking-wide">{{ $v->code }}</div>
                <div class="text-sm">{{ $v->name }}</div>
                <div class="text-xs text-espresso">
                    {{ $v->type === 'PERCENT' ? $v->value . '%' : $rp($v->value) }}
                    @if ($v->min_purchase > 0) · min. {{ $rp($v->min_purchase) }} @endif
                    @if ($v->type === 'PERCENT' && $v->max_discount) · maks. {{ $rp($v->max_discount) }} @endif
                </div>
                <div class="text-xs text-espresso">
                    @if ($v->starts_on || $v->ends_on) {{ $v->starts_on?->format('d/m/Y') ?? '…' }} – {{ $v->ends_on?->format('d/m/Y') ?? '…' }} · @endif
                    dipakai {{ $v->used_count }}{{ $v->usage_limit !== null ? ' / ' . $v->usage_limit : '×' }}
                </div>
            </div>
            <span class="text-xs rounded px-2 py-0.5 shrink-0 {{ $state[1] }}">{{ $state[0] }}</span>
        </div>

        <details class="mt-2">
            <summary class="text-sm text-espresso underline cursor-pointer">Ubah</summary>
            <form method="POST" action="{{ route('vouchers.update', $v) }}" class="space-y-2 mt-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $v->name }}" required maxlength="80" class="{{ $input }}">
                <div class="grid grid-cols-2 gap-2">
                    <select name="type" class="{{ $input }}">
                        <option value="PERCENT" @selected($v->type === 'PERCENT')>Persen (%)</option>
                        <option value="NOMINAL" @selected($v->type === 'NOMINAL')>Rupiah (Rp)</option>
                    </select>
                    <input type="number" name="value" value="{{ $v->value }}" required min="1" step="1" class="{{ $input }}">
                    <input type="number" name="min_purchase" value="{{ $v->min_purchase }}" min="0" step="1" placeholder="Min. belanja" class="{{ $input }}">
                    <input type="number" name="max_discount" value="{{ $v->max_discount }}" min="0" step="1" placeholder="Batas potongan" class="{{ $input }}">
                    <input type="date" name="starts_on" value="{{ $v->starts_on?->toDateString() }}" class="{{ $input }}">
                    <input type="date" name="ends_on" value="{{ $v->ends_on?->toDateString() }}" class="{{ $input }}">
                </div>
                <input type="number" name="usage_limit" value="{{ $v->usage_limit }}" min="1" step="1" placeholder="Kuota (kosong = tanpa batas)" class="{{ $input }}">
                <button class="w-full bg-espresso text-cream rounded-lg py-1 text-sm">Simpan</button>
            </form>
        </details>

        <form method="POST" action="{{ route('vouchers.toggle', $v) }}" class="mt-2">
            @csrf
            <button class="w-full bg-deep text-cream rounded-lg py-1 text-sm">{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">🎟</div>
        Belum ada voucher.
    </div>
@endforelse
@endsection
