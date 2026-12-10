@extends('layouts.app')
@section('title', 'Modal & Penarikan — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $input = 'w-full h-11 rounded-xl border border-cream bg-white px-3';
@endphp

<div x-data="{ tab: @js($tab), del: null }">
    <h2 class="text-xl font-bold mb-3">Modal &amp; penarikan Owner</h2>

    <div class="bg-yellow-100 text-yellow-900 text-xs rounded-xl p-3 mb-3">
        Modal yang Anda masukkan <b>bukan pendapatan</b>, dan uang yang Anda ambil <b>bukan biaya</b>. Keduanya hanya dicatat agar arus uang jelas dan tidak mengacaukan laba rugi.
    </div>

    <div class="bg-espresso text-cream rounded-2xl p-4 mb-3">
        <div class="text-xs opacity-80">Modal masuk dikurangi penarikan</div>
        <div class="text-2xl font-bold mt-0.5">{{ $balance < 0 ? '− ' : '' }}{{ $rp(abs($balance)) }}</div>
        <div class="grid grid-cols-2 gap-3 mt-3 text-sm">
            <div><div class="text-xs opacity-70">Total modal masuk</div><div class="font-semibold">{{ $rp($capitalTotal) }}</div></div>
            <div><div class="text-xs opacity-70">Total penarikan</div><div class="font-semibold">{{ $rp($withdrawalsTotal) }}</div></div>
        </div>
    </div>

    {{-- Tab --}}
    <div class="grid grid-cols-2 gap-1 bg-cream rounded-xl p-1 mb-3 text-sm font-medium">
        <button type="button" x-on:click="tab = 'modal'" :class="tab === 'modal' ? 'bg-white text-espresso shadow-sm' : 'text-espresso/70'" class="ovi-plain h-10 rounded-lg">Modal masuk</button>
        <button type="button" x-on:click="tab = 'penarikan'" :class="tab === 'penarikan' ? 'bg-white text-espresso shadow-sm' : 'text-espresso/70'" class="ovi-plain h-10 rounded-lg">Penarikan Owner</button>
    </div>

    {{-- ========== MODAL MASUK ========== --}}
    <div x-show="tab === 'modal'" x-cloak>
        <form method="POST" action="{{ route('finance.capital.store') }}" x-data="{ amt: '' }" class="bg-cream rounded-2xl p-4 mb-3 space-y-2">
            @csrf
            <div class="font-semibold">Catat modal masuk</div>
            <input type="number" name="amount" x-model="amt" min="1" step="1" inputmode="numeric" required placeholder="Jumlah (Rp)" class="{{ $input }}">
            <div class="text-xs text-espresso h-4" x-text="amt > 0 ? 'Rp ' + Number(amt).toLocaleString('id-ID') : ''"></div>
            <input type="date" name="entry_date" required value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
            <input type="text" name="note" maxlength="150" placeholder="Keterangan (mis. tambah modal bulan Desember)" class="{{ $input }}">
            <button :disabled="!(amt > 0)" :class="amt > 0 ? '' : 'opacity-50'" class="w-full h-11 bg-caramel text-white font-semibold rounded-xl">Simpan modal</button>
        </form>

        <div class="text-xs uppercase tracking-wide text-espresso/50 mb-1.5 mt-4">Riwayat modal masuk</div>
        @forelse ($capital as $c)
            <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 text-sm">
                <div class="min-w-0">
                    <div class="text-xs text-espresso">{{ $c->entry_date->format('d/m/Y') }}</div>
                    <div class="truncate">{{ $c->note ?: '-' }}</div>
                </div>
                <div class="text-right shrink-0">
                    <div class="font-bold text-green-800">+ {{ $rp($c->amount) }}</div>
                    <button type="button" class="ovi-plain text-xs text-red-700 underline pt-1"
                            x-on:click="del = @js(['action' => route('finance.capital.destroy', $c), 'text' => 'Hapus catatan modal ' . $rp($c->amount) . ' tanggal ' . $c->entry_date->format('d/m/Y') . '?'])">Hapus</button>
                </div>
            </div>
        @empty
            <div class="bg-cream rounded-xl p-5 text-center text-sm text-espresso">Belum ada modal yang dicatat.</div>
        @endforelse
    </div>

    {{-- ========== PENARIKAN ========== --}}
    <div x-show="tab === 'penarikan'" x-cloak>
        <form method="POST" action="{{ route('finance.withdrawals.store') }}" x-data="{ amt: '' }" class="bg-cream rounded-2xl p-4 mb-3 space-y-2">
            @csrf
            <div class="font-semibold">Catat penarikan Owner</div>
            <input type="number" name="amount" x-model="amt" min="1" step="1" inputmode="numeric" required placeholder="Jumlah (Rp)" class="{{ $input }}">
            <div class="text-xs text-espresso h-4" x-text="amt > 0 ? 'Rp ' + Number(amt).toLocaleString('id-ID') : ''"></div>
            <input type="date" name="withdrawal_date" required value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}">
            <input type="text" name="note" maxlength="150" placeholder="Keterangan (mis. ambil laba pekan ini)" class="{{ $input }}">
            <button :disabled="!(amt > 0)" :class="amt > 0 ? '' : 'opacity-50'" class="w-full h-11 bg-espresso text-cream font-semibold rounded-xl">Simpan penarikan</button>
        </form>

        <div class="text-xs uppercase tracking-wide text-espresso/50 mb-1.5 mt-4">Riwayat penarikan</div>
        @forelse ($withdrawals as $w)
            <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 text-sm">
                <div class="min-w-0">
                    <div class="text-xs text-espresso">{{ $w->withdrawal_date->format('d/m/Y') }}</div>
                    <div class="truncate">{{ $w->note ?: '-' }}</div>
                </div>
                <div class="text-right shrink-0">
                    <div class="font-bold text-red-700">− {{ $rp($w->amount) }}</div>
                    <button type="button" class="ovi-plain text-xs text-red-700 underline pt-1"
                            x-on:click="del = @js(['action' => route('finance.withdrawals.destroy', $w), 'text' => 'Hapus catatan penarikan ' . $rp($w->amount) . ' tanggal ' . $w->withdrawal_date->format('d/m/Y') . '?'])">Hapus</button>
                </div>
            </div>
        @empty
            <div class="bg-cream rounded-xl p-5 text-center text-sm text-espresso">Belum ada penarikan yang dicatat.</div>
        @endforelse
    </div>

    {{-- Rekap per bulan --}}
    <div class="bg-white border border-cream rounded-2xl p-4 mt-5">
        <div class="font-semibold mb-2">Rekap 6 bulan terakhir</div>
        <div class="grid grid-cols-[1fr_auto_auto] gap-x-4 gap-y-1.5 text-sm">
            <div class="text-xs text-espresso/60">Bulan</div><div class="text-xs text-espresso/60 text-right">Modal</div><div class="text-xs text-espresso/60 text-right">Penarikan</div>
            @foreach ($months as $m)
                <div>{{ $m['label'] }}</div>
                <div class="text-right {{ $m['capital'] ? 'text-green-800 font-medium' : 'text-espresso/40' }}">{{ $rp($m['capital']) }}</div>
                <div class="text-right {{ $m['withdrawals'] ? 'text-red-700 font-medium' : 'text-espresso/40' }}">{{ $rp($m['withdrawals']) }}</div>
            @endforeach
        </div>
    </div>

    {{-- Konfirmasi hapus --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-3" x-on:keydown.escape.window="del = null">
        <div class="absolute inset-0 bg-black/40" x-on:click="del = null"></div>
        <div class="relative w-full max-w-sm bg-white rounded-2xl p-5 shadow-xl">
            <div class="font-bold text-lg">Hapus catatan?</div>
            <p class="text-sm text-espresso mt-1" x-text="del ? del.text : ''"></p>
            <div class="grid grid-cols-2 gap-2 mt-4 text-sm font-medium">
                <button type="button" x-on:click="del = null" class="ovi-plain h-11 rounded-xl bg-cream text-espresso">Batal</button>
                <form method="POST" :action="del ? del.action : ''">
                    @csrf @method('DELETE')
                    <button class="w-full h-11 rounded-xl bg-red-700 text-white">Ya, hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
