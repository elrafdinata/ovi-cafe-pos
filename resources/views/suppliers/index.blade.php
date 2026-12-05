@extends('layouts.app')
@section('title', 'Supplier — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('purchases.manage');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Supplier</h2>
    <a href="{{ route('purchases') }}" class="text-sm text-espresso underline">← Pembelian</a>
</div>

@if ($canManage)
    <form method="POST" action="{{ route('suppliers.store') }}" class="bg-cream rounded-xl p-3 mb-4 space-y-2">
        @csrf
        <div class="font-medium">Supplier baru</div>
        <input type="text" name="name" placeholder="Nama supplier *" required maxlength="100" class="{{ $input }}">
        <div class="grid grid-cols-2 gap-2">
            <input type="text" name="phone" placeholder="Telepon" maxlength="30" class="{{ $input }}">
            <input type="text" name="address" placeholder="Alamat" maxlength="200" class="{{ $input }}">
        </div>
        <input type="text" name="notes" placeholder="Catatan" maxlength="200" class="{{ $input }}">
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Tambah supplier</button>
    </form>
@endif

@forelse ($suppliers as $s)
    <div class="bg-white border border-cream rounded-xl p-3 mb-2 {{ $s->is_active ? '' : 'opacity-60' }}">
        @if ($canManage)
            <form method="POST" action="{{ route('suppliers.update', $s) }}" class="space-y-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $s->name }}" required maxlength="100" class="{{ $input }} font-semibold">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="phone" value="{{ $s->phone }}" placeholder="Telepon" maxlength="30" class="{{ $input }}">
                    <input type="text" name="address" value="{{ $s->address }}" placeholder="Alamat" maxlength="200" class="{{ $input }}">
                </div>
                <input type="text" name="notes" value="{{ $s->notes }}" placeholder="Catatan" maxlength="200" class="{{ $input }}">
                <button class="w-full bg-espresso text-cream rounded-lg py-1 text-sm">Simpan</button>
            </form>
            <form method="POST" action="{{ route('suppliers.toggle', $s) }}" class="mt-2">
                @csrf
                <button class="w-full bg-deep text-cream rounded-lg py-1 text-sm">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        @else
            <div class="font-semibold">{{ $s->name }}</div>
            <div class="text-xs text-espresso">{{ $s->phone }} {{ $s->address }}</div>
        @endif
        <div class="text-xs text-espresso mt-1">{{ $s->purchase_orders_count }} pembelian</div>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">Belum ada supplier.</div>
@endforelse
@endsection
