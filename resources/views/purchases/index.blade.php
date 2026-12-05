@extends('layouts.app')
@section('title', 'Pembelian — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('purchases.manage');
    $tabs = ['ORDERED' => 'Dipesan', 'RECEIVED' => 'Diterima', 'DEBT' => 'Utang', 'CANCELLED' => 'Batal', 'ALL' => 'Semua'];
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pembelian</h2>
    <div class="flex gap-2 text-sm">
        <a href="{{ route('suppliers') }}" class="bg-cream text-espresso px-3 py-2 rounded-lg">🚚 Supplier</a>
        @if ($canManage)
            <a href="{{ route('purchases.create') }}" class="bg-caramel text-white font-semibold px-3 py-2 rounded-lg">+ Pembelian</a>
        @endif
    </div>
</div>

<div class="bg-cream rounded-xl p-3 mb-3 flex justify-between text-sm">
    <span>Total utang ke supplier</span>
    <b class="{{ $debt > 0 ? 'text-red-700' : 'text-espresso' }}">{{ \App\Support\Fmt::rp($debt) }}</b>
</div>

<div class="flex gap-2 overflow-x-auto mb-3 text-sm">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('purchases', ['status' => $key]) }}"
           class="px-4 py-2 rounded-full whitespace-nowrap {{ $status === $key ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
    @endforeach
</div>

@forelse ($orders as $p)
    <a href="{{ route('purchases.show', $p) }}" class="block bg-white border border-cream rounded-xl p-3 mb-2">
        <div class="flex justify-between items-start">
            <div class="font-bold">{{ $p->po_number }}</div>
            <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Fmt::purchaseClass($p->status) }}">{{ \App\Support\Fmt::purchaseStatus($p->status) }}</span>
        </div>
        <div class="text-xs text-espresso">{{ $p->supplier->name }} · {{ $p->created_at->format('d/m/Y') }}</div>
        <div class="flex justify-between mt-1 text-sm">
            <span>Total <b>{{ \App\Support\Fmt::rp($p->total) }}</b></span>
            @if ($p->status !== 'CANCELLED' && $p->remaining() > 0)
                <span class="text-red-700">Sisa utang {{ \App\Support\Fmt::rp($p->remaining()) }}</span>
            @elseif ($p->status !== 'CANCELLED')
                <span class="text-green-700">Lunas</span>
            @endif
        </div>
    </a>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">🧾</div>
        Tidak ada pembelian.
    </div>
@endforelse
@endsection
