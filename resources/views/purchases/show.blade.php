@extends('layouts.app')
@section('title', $po->po_number . ' — Pembelian')

@section('content')
@php
    $canManage = auth()->user()->can_do('purchases.manage');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <a href="{{ route('purchases') }}" class="text-sm text-espresso underline">← Pembelian</a>
    <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Fmt::purchaseClass($po->status) }}">{{ \App\Support\Fmt::purchaseStatus($po->status) }}</span>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3">
    <div class="text-xl font-bold">{{ $po->po_number }}</div>
    <div class="text-sm text-espresso">{{ $po->supplier->name }}</div>
    <div class="text-xs text-espresso mt-1">
        Dipesan {{ $po->ordered_at?->format('d/m/Y H:i') }}
        @if ($po->received_at) · Diterima {{ $po->received_at->format('d/m/Y H:i') }} @endif
        @if ($po->creator) · oleh {{ $po->creator->name }} @endif
    </div>
    @if ($po->notes) <div class="text-sm mt-2">Catatan: {{ $po->notes }}</div> @endif
</div>

@if ($po->status === 'ORDERED' && $canManage)
    <form method="POST" action="{{ route('purchases.receive', $po) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-3">
        @csrf
        <div class="font-medium">Terima barang</div>
        <p class="text-xs text-espresso">Sesuaikan jumlah dan harga dengan yang benar-benar diterima / tertera di nota. Isi 0 jika bahan tidak diterima.</p>
        @foreach ($po->items as $it)
            <div class="border-b border-cream pb-3 last:border-0 last:pb-0">
                <div class="font-semibold text-sm">{{ $it->ingredient->name }}
                    <span class="text-xs text-espresso">(pesan {{ \App\Support\Fmt::qty($it->qty) }} {{ $it->ingredient->unit }})</span></div>
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div>
                        <label class="text-xs text-espresso">Diterima ({{ $it->ingredient->unit }})</label>
                        <input type="number" min="0" step="any" required class="{{ $input }}"
                               name="received[{{ $it->id }}][qty]" value="{{ old('received.' . $it->id . '.qty', (float) $it->qty) }}">
                    </div>
                    <div>
                        <label class="text-xs text-espresso">Harga total (Rp)</label>
                        <input type="number" min="0" step="1" required class="{{ $input }}"
                               name="received[{{ $it->id }}][total]" value="{{ old('received.' . $it->id . '.total', (int) $it->line_total) }}">
                    </div>
                </div>
            </div>
        @endforeach
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Terima barang &amp; tambah stok</button>
    </form>
@else
    <div class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
        @foreach ($po->items as $it)
            <div class="p-3 flex justify-between gap-3 text-sm">
                <div>
                    <div class="font-semibold">{{ $it->ingredient->name }}</div>
                    <div class="text-xs text-espresso">
                        Pesan {{ \App\Support\Fmt::qty($it->qty) }} {{ $it->ingredient->unit }}
                        @if ($po->status === 'RECEIVED') · diterima {{ \App\Support\Fmt::qty($it->qty_received) }} @endif
                    </div>
                </div>
                <div class="font-bold">{{ \App\Support\Fmt::rp($it->line_total) }}</div>
            </div>
        @endforeach
    </div>
@endif

<div class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3">
    <div class="flex justify-between"><span>Total</span><b>{{ \App\Support\Fmt::rp($po->total) }}</b></div>
    <div class="flex justify-between"><span>Sudah dibayar</span><span>{{ \App\Support\Fmt::rp($po->paid_amount) }}</span></div>
    <div class="flex justify-between font-bold border-t border-white pt-1">
        <span>Sisa utang</span><span class="{{ $po->remaining() > 0 ? 'text-red-700' : 'text-green-700' }}">{{ \App\Support\Fmt::rp($po->remaining()) }}</span>
    </div>
</div>

@if ($canManage && $po->status !== 'CANCELLED' && $po->remaining() > 0)
    <form method="POST" action="{{ route('purchases.pay', $po) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2">
        @csrf
        <div class="font-medium">Catat pembayaran ke supplier</div>
        <div class="grid grid-cols-2 gap-2">
            <input type="number" name="amount" min="1" step="1" required placeholder="Jumlah (Rp)" value="{{ old('amount') }}" class="{{ $input }}">
            <select name="method" class="{{ $input }}">
                <option value="CASH">Tunai</option>
                <option value="TRANSFER">Transfer</option>
            </select>
        </div>
        <input type="text" name="note" maxlength="150" placeholder="Catatan (opsional)" value="{{ old('note') }}" class="{{ $input }}">
        <button class="w-full bg-espresso text-cream rounded-lg py-2 text-sm">Simpan pembayaran</button>
    </form>
@endif

@if ($po->payments->count())
    <div class="bg-white border border-cream rounded-xl p-3 mb-3">
        <div class="font-medium mb-2 text-sm">Riwayat pembayaran</div>
        @foreach ($po->payments as $pay)
            <div class="flex justify-between text-xs text-espresso py-1">
                <span>{{ $pay->created_at->format('d/m/Y H:i') }} · {{ $pay->method === 'CASH' ? 'Tunai' : 'Transfer' }} @if ($pay->note) · {{ $pay->note }} @endif</span>
                <b>{{ \App\Support\Fmt::rp($pay->amount) }}</b>
            </div>
        @endforeach
    </div>
@endif

@if ($canManage && $po->status === 'ORDERED' && (int) $po->paid_amount === 0)
    <form method="POST" action="{{ route('purchases.cancel', $po) }}" onsubmit="return confirm('Batalkan pembelian ini?')">
        @csrf
        <button class="w-full bg-red-100 text-red-700 rounded-lg py-2 text-sm">Batalkan pembelian</button>
    </form>
@endif
@endsection
