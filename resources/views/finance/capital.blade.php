@extends('layouts.app')
@section('title', 'Modal & Penarikan — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Modal &amp; penarikan Owner</h2>
    <a href="{{ route('finance') }}" class="text-sm text-espresso underline">← Keuangan</a>
</div>

<div class="bg-yellow-100 text-yellow-900 text-xs rounded-lg p-3 mb-3">
    Modal yang Anda masukkan <b>bukan pendapatan</b>, dan uang yang Anda ambil <b>bukan biaya</b>. Keduanya hanya dicatat agar arus uang jelas dan tidak mengacaukan laba rugi.
</div>

<div class="grid grid-cols-2 gap-3 mb-4">
    <div class="bg-cream rounded-xl p-3"><div class="text-xs text-espresso">Total modal masuk</div><div class="font-bold">{{ $rp($capitalTotal) }}</div></div>
    <div class="bg-cream rounded-xl p-3"><div class="text-xs text-espresso">Total penarikan</div><div class="font-bold">{{ $rp($withdrawalsTotal) }}</div></div>
</div>

<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <form method="POST" action="{{ route('finance.capital.store') }}" class="bg-cream rounded-xl p-3 mb-3 space-y-2">
            @csrf
            <div class="font-medium">Modal masuk</div>
            <input type="number" name="amount" min="1" step="1" required placeholder="Jumlah (Rp)" class="{{ $input }}">
            <input type="date" name="entry_date" required value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
            <input type="text" name="note" maxlength="150" placeholder="Keterangan" class="{{ $input }}">
            <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Simpan modal</button>
        </form>
        @foreach ($capital as $c)
            <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 text-sm">
                <div class="min-w-0"><div class="text-xs text-espresso">{{ $c->entry_date->format('d/m/Y') }}</div><div class="truncate">{{ $c->note ?: '-' }}</div></div>
                <div class="text-right shrink-0">
                    <b>{{ $rp($c->amount) }}</b>
                    <form method="POST" action="{{ route('finance.capital.destroy', $c) }}" onsubmit="return confirm('Hapus catatan ini?')">
                        @csrf @method('DELETE')<button class="text-xs text-red-700 underline">Hapus</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <div>
        <form method="POST" action="{{ route('finance.withdrawals.store') }}" class="bg-cream rounded-xl p-3 mb-3 space-y-2">
            @csrf
            <div class="font-medium">Penarikan Owner</div>
            <input type="number" name="amount" min="1" step="1" required placeholder="Jumlah (Rp)" class="{{ $input }}">
            <input type="date" name="withdrawal_date" required value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
            <input type="text" name="note" maxlength="150" placeholder="Keterangan" class="{{ $input }}">
            <button class="w-full bg-espresso text-cream font-semibold rounded-lg py-2">Simpan penarikan</button>
        </form>
        @foreach ($withdrawals as $w)
            <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 text-sm">
                <div class="min-w-0"><div class="text-xs text-espresso">{{ $w->withdrawal_date->format('d/m/Y') }}</div><div class="truncate">{{ $w->note ?: '-' }}</div></div>
                <div class="text-right shrink-0">
                    <b>{{ $rp($w->amount) }}</b>
                    <form method="POST" action="{{ route('finance.withdrawals.destroy', $w) }}" onsubmit="return confirm('Hapus catatan ini?')">
                        @csrf @method('DELETE')<button class="text-xs text-red-700 underline">Hapus</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
