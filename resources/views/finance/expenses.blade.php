@extends('layouts.app')
@section('title', 'Pengeluaran — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pengeluaran</h2>
    <a href="{{ route('finance') }}" class="text-sm text-espresso underline">← Keuangan</a>
</div>

<form method="POST" action="{{ route('finance.expenses.store') }}" class="bg-cream rounded-xl p-3 mb-4 space-y-2">
    @csrf
    <div class="font-medium">Catat pengeluaran</div>
    <div class="grid grid-cols-2 gap-2">
        <select name="expense_category_id" required class="{{ $input }}">
            <option value="">— kategori —</option>
            @foreach ($categories->where('is_active', true) as $c)
                <option value="{{ $c->id }}" @selected((string) old('expense_category_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <input type="number" name="amount" min="1" step="1" required placeholder="Jumlah (Rp)" value="{{ old('amount') }}" class="{{ $input }}">
        <input type="date" name="expense_date" required value="{{ old('expense_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
        <select name="source" class="{{ $input }}">
            <option value="OTHER" @selected(old('source') === 'OTHER')>Sumber: lainnya</option>
            <option value="DRAWER" @selected(old('source') === 'DRAWER')>Sumber: kas laci</option>
        </select>
    </div>
    <input type="text" name="note" maxlength="150" placeholder="Keterangan (opsional)" value="{{ old('note') }}" class="{{ $input }}">
    <p class="text-xs text-espresso">Pilih <b>kas laci</b> bila uangnya diambil dari laci kasir. Pengeluaran itu otomatis mengurangi kas shift {{ $openShift ? '(shift sedang terbuka)' : '(saat ini TIDAK ada shift terbuka)' }}.</p>
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Simpan pengeluaran</button>
</form>

<form method="GET" action="{{ route('finance.expenses') }}" class="flex gap-2 items-center mb-3 text-sm">
    <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="flex-1 rounded-lg border border-cream bg-white px-3 py-2">
    <button class="bg-espresso text-cream px-4 py-2 rounded-lg">Tampilkan</button>
</form>

<div class="bg-cream rounded-xl p-3 mb-3 flex justify-between">
    <span class="text-sm">Total {{ $month->translatedFormat('F Y') }}</span><b>{{ $rp($total) }}</b>
</div>

@forelse ($expenses as $e)
    <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 items-start">
        <div class="min-w-0 text-sm">
            <div class="font-semibold">{{ $e->category->name }}</div>
            <div class="text-xs text-espresso">{{ $e->expense_date->format('d/m/Y') }} · {{ $e->source === 'DRAWER' ? 'kas laci' : 'lainnya' }}@if ($e->creator) · {{ $e->creator->name }} @endif</div>
            @if ($e->note) <div class="text-xs">{{ $e->note }}</div> @endif
        </div>
        <div class="text-right shrink-0">
            <div class="font-bold">{{ $rp($e->amount) }}</div>
            <form method="POST" action="{{ route('finance.expenses.destroy', $e) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">
                @csrf @method('DELETE')
                <button class="text-xs text-red-700 underline">Hapus</button>
            </form>
        </div>
    </div>
@empty
    <div class="bg-cream rounded-xl p-5 text-center text-sm text-espresso">Belum ada pengeluaran di bulan ini.</div>
@endforelse

<div class="bg-white border border-cream rounded-xl p-3 mt-4">
    <div class="font-medium text-sm mb-2">Kategori biaya</div>
    <form method="POST" action="{{ route('finance.categories.store') }}" class="flex gap-2 mb-3">
        @csrf
        <input type="text" name="name" required maxlength="60" placeholder="Kategori baru" class="flex-1 min-w-0 {{ $input }}">
        <button class="bg-espresso text-cream px-4 rounded-lg text-sm">Tambah</button>
    </form>
    @foreach ($categories as $c)
        <form method="POST" action="{{ route('finance.categories.toggle', $c) }}" class="flex justify-between items-center py-1 text-sm {{ $c->is_active ? '' : 'opacity-60' }}">
            @csrf
            <span>{{ $c->name }}</span>
            <button class="text-xs underline text-espresso">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
    @endforeach
</div>
@endsection
