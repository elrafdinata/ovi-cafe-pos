@extends('layouts.app')
@section('title', 'Kas & Shift — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $canClose = auth()->user()->can_do('cash_shift.close');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<h2 class="text-xl font-bold mb-3">Kas &amp; shift</h2>

@if ($current)
<div class="d13-shift">
<div class="d13-shift-col">
    <div class="bg-green-100 text-green-900 rounded-xl p-4 mb-3">
        <div class="font-bold">Shift terbuka</div>
        <div class="text-sm">Sejak {{ $current->opened_at->format('d/m/Y H:i') }}@if ($current->opener) · dibuka oleh {{ $current->opener->name }} @endif</div>
    </div>

    <div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm space-y-1">
        <div class="flex justify-between"><span>Kas awal</span><span>{{ $rp($current->opening_cash) }}</span></div>
        <div class="flex justify-between"><span>Penjualan tunai ({{ $sum['orders'] }} pembayaran)</span><span>+ {{ $rp($sum['cash_sales']) }}</span></div>
        <div class="flex justify-between"><span>Kas masuk lain</span><span>+ {{ $rp($sum['cash_in']) }}</span></div>
        <div class="flex justify-between"><span>Kas keluar</span><span>− {{ $rp($sum['cash_out']) }}</span></div>
        <div class="flex justify-between font-bold text-base border-t border-cream pt-1">
            <span>Uang seharusnya di laci</span><span>{{ $rp($sum['expected']) }}</span>
        </div>
        <div class="flex justify-between text-xs text-espresso pt-1">
            <span>Non-tunai shift ini: QRIS {{ $rp($sum['qris']) }} · Transfer {{ $rp($sum['transfer']) }}</span>
        </div>
    </div>

    <a href="{{ route('shifts.show', $current) }}" class="block text-center bg-cream text-espresso rounded-lg py-2 text-sm mb-3">Lihat rincian shift</a>
</div>
<div class="d13-shift-col">
    <form method="POST" action="{{ route('shifts.movement', $current) }}" class="bg-cream rounded-xl p-3 mb-3 space-y-2">
        @csrf
        <div class="font-medium">Catat kas masuk / keluar</div>
        <div class="grid grid-cols-2 gap-2">
            <select name="type" class="{{ $input }}">
                <option value="OUT">Kas keluar (ambil dari laci)</option>
                <option value="IN">Kas masuk (tambah ke laci)</option>
            </select>
            <input type="number" name="amount" min="1" step="1" required placeholder="Jumlah (Rp)" class="{{ $input }}">
        </div>
        <input type="text" name="note" required maxlength="150" placeholder="Keterangan (mis. beli es batu)" class="{{ $input }}">
        <button class="w-full bg-espresso text-cream rounded-lg py-2 text-sm">Simpan</button>
    </form>

    @if ($canClose)
        <form method="POST" action="{{ route('shifts.close', $current) }}" class="bg-white border border-cream rounded-xl p-3 mb-4 space-y-2"
              onsubmit="return confirm('Tutup shift sekarang?')">
            @csrf
            <div class="font-medium">Tutup shift</div>
            <p class="text-xs text-espresso">Hitung uang fisik di laci lalu isi di bawah. Sistem membandingkannya dengan angka seharusnya ({{ $rp($sum['expected']) }}).</p>
            <input type="number" name="counted_cash" min="0" step="1" required placeholder="Uang di laci sekarang (Rp)" class="{{ $input }}">
            <input type="text" name="notes" maxlength="200" placeholder="Catatan (opsional)" class="{{ $input }}">
            <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Tutup shift</button>
        </form>
    @endif
</div>
</div>
@else
    <form method="POST" action="{{ route('shifts.open') }}" class="d13-narrow bg-cream rounded-xl p-4 mb-4 space-y-2">
        @csrf
        <div class="font-medium">Buka shift</div>
        <p class="text-xs text-espresso">Hitung uang modal di laci sebelum mulai berjualan, lalu isi di bawah.</p>
        <input type="number" name="opening_cash" min="0" step="1" required placeholder="Kas awal di laci (Rp)" class="{{ $input }}">
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Buka shift</button>
    </form>
@endif

<div class="font-medium mb-2 text-sm">Riwayat shift</div>
<div class="d13-hist">
@forelse ($history as $h)
    <a href="{{ route('shifts.show', $h) }}" class="block bg-white border border-cream rounded-xl p-3 mb-2 text-sm">
        <div class="flex justify-between">
            <span class="font-semibold">{{ $h->opened_at->format('d/m/Y H:i') }} → {{ $h->closed_at?->format('H:i') }}</span>
            @php $d = (int) $h->difference; @endphp
            <span class="font-bold {{ $d === 0 ? 'text-green-700' : ($d < 0 ? 'text-red-700' : 'text-orange-700') }}">
                {{ $d === 0 ? 'Pas' : ($d < 0 ? 'Kurang ' : 'Lebih ') . $rp(abs($d)) }}
            </span>
        </div>
        <div class="text-xs text-espresso">{{ $h->opener?->name }} · seharusnya {{ $rp($h->expected_cash) }} · di laci {{ $rp($h->counted_cash) }}</div>
    </a>
@empty
    <div class="bg-cream rounded-xl p-4 text-center text-sm text-espresso">Belum ada shift yang selesai.</div>
@endforelse
</div>
@endsection
