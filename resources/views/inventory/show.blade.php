@extends('layouts.app')
@section('title', $ing->name . ' — Stok')

@section('content')
@php
    $canManage = auth()->user()->can_do('inventory.manage');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <a href="{{ route('inventory') }}" class="text-sm text-espresso underline">← Stok</a>
    @unless ($ing->is_active) <span class="text-xs rounded px-2 py-0.5 bg-red-100 text-red-700">Nonaktif</span> @endunless
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3">
    <div class="text-xl font-bold">{{ $ing->name }}</div>
    <div class="text-3xl font-bold mt-1 {{ (float) $ing->stock <= 0 ? 'text-red-700' : 'text-espresso' }}">
        {{ \App\Support\Fmt::qty($ing->stock) }} <span class="text-lg">{{ $ing->unit }}</span>
    </div>
    <div class="text-sm text-espresso mt-1">
        Harga rata-rata: {{ \App\Support\Fmt::unitCost($ing->cost_per_unit) }} / {{ $ing->unit }} ·
        Nilai: {{ \App\Support\Fmt::rp(max(0, (float) $ing->stock) * (float) $ing->cost_per_unit) }}
    </div>
    @if ($ing->isLow()) <div class="mt-2 text-sm bg-orange-100 text-orange-900 rounded-lg p-2">⚠ Stok menipis (minimum {{ \App\Support\Fmt::qty($ing->min_stock) }} {{ $ing->unit }}).</div> @endif
</div>

@if ($canManage)
    <form method="POST" action="{{ route('inventory.adjust', $ing) }}" class="bg-cream rounded-xl p-3 mb-3 space-y-2"
          x-data="{ mode: '{{ old('mode', 'COUNT') }}' }">
        @csrf
        <div class="font-medium">Koreksi stok</div>
        <select name="mode" x-model="mode" class="{{ $input }}">
            <option value="COUNT">Opname — masukkan jumlah fisik sebenarnya</option>
            <option value="WASTE">Buang / rusak — kurangi stok</option>
            <option value="ADD">Tambah manual — tambah stok</option>
        </select>
        <input type="number" name="qty" value="{{ old('qty') }}" min="0" step="any" required class="{{ $input }}"
               x-bind:placeholder="mode === 'COUNT' ? 'Jumlah fisik sekarang ({{ $ing->unit }})' : 'Jumlah ({{ $ing->unit }})'">
        <input type="text" name="note" value="{{ old('note') }}" maxlength="150" class="{{ $input }}"
               x-bind:placeholder="mode === 'WASTE' ? 'Alasan (wajib), mis. tumpah / kedaluwarsa' : 'Catatan (opsional)'">
        <button class="w-full bg-espresso text-cream rounded-lg py-2">Simpan koreksi</button>
        <p class="text-xs text-espresso">Pembelian dari supplier sebaiknya dicatat lewat menu Pembelian agar harga rata-rata ikut diperbarui.</p>
    </form>

    <form method="POST" action="{{ route('inventory.update', $ing) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2">
        @csrf @method('PUT')
        <div class="font-medium">Data bahan</div>
        <input type="text" name="name" value="{{ old('name', $ing->name) }}" required maxlength="80" class="{{ $input }}">
        <div class="grid grid-cols-3 gap-2">
            <div>
                <label class="block text-xs text-espresso">Satuan</label>
                <input type="text" name="unit" value="{{ old('unit', $ing->unit) }}" required maxlength="10" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-xs text-espresso">Stok minimum</label>
                <input type="number" name="min_stock" value="{{ old('min_stock', (float) $ing->min_stock) }}" min="0" step="any" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-xs text-espresso">Harga/satuan</label>
                <input type="number" name="cost_per_unit" value="{{ old('cost_per_unit', (float) $ing->cost_per_unit) }}" min="0" step="any" class="{{ $input }}">
            </div>
        </div>
        <select name="supplier_id" class="{{ $input }}">
            <option value="">Supplier (opsional)</option>
            @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) old('supplier_id', $ing->supplier_id) === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <p class="text-xs text-espresso">Mengubah satuan tidak mengubah angka stok dan resep yang sudah ada. Sesuaikan sendiri bila perlu.</p>
        <button class="w-full bg-espresso text-cream rounded-lg py-2 text-sm">Simpan data</button>
    </form>

    <form method="POST" action="{{ route('inventory.toggle', $ing) }}" class="mb-4">
        @csrf
        <button class="w-full bg-deep text-cream rounded-lg py-2 text-sm">{{ $ing->is_active ? 'Nonaktifkan bahan' : 'Aktifkan bahan' }}</button>
    </form>
@endif

<div class="bg-white border border-cream rounded-xl p-3 mb-3">
    <div class="font-medium mb-2 text-sm">Riwayat stok (50 terakhir)</div>
    @forelse ($movements as $m)
        <div class="flex justify-between gap-3 py-1.5 border-b border-cream last:border-0 text-sm">
            <div class="min-w-0">
                <div>{{ \App\Support\Fmt::movement($m->type) }}</div>
                <div class="text-xs text-espresso truncate">
                    {{ $m->created_at->format('d/m H:i') }}@if ($m->user) · {{ $m->user->name }} @endif
                    @if ($m->note) · {{ $m->note }} @endif
                </div>
            </div>
            <div class="text-right shrink-0">
                <div class="font-semibold {{ (float) $m->qty_change < 0 ? 'text-red-700' : 'text-green-700' }}">
                    {{ (float) $m->qty_change > 0 ? '+' : '' }}{{ \App\Support\Fmt::qty($m->qty_change) }}
                </div>
                <div class="text-xs text-espresso">saldo {{ \App\Support\Fmt::qty($m->balance_after) }}</div>
            </div>
        </div>
    @empty
        <div class="text-xs text-espresso">Belum ada pergerakan stok.</div>
    @endforelse
</div>
@endsection
