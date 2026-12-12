@extends('layouts.app')
@section('title', 'Riwayat Perubahan — OVI CAFE POS')

@section('content')
@php $input = 'rounded-lg border border-cream bg-white px-3 py-2'; @endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Riwayat perubahan</h2>
</div>

<p class="text-xs text-espresso mb-3">Mencatat kejadian penting: siapa melakukan apa dan kapan. Catatan ini tidak bisa diubah atau dihapus dari aplikasi.</p>

<form method="GET" action="{{ route('audit') }}" data-live class="flex gap-2 mb-4 text-sm">
    <select name="group" class="{{ $input }}">
        <option value="">Semua jenis</option>
        @foreach ($groups as $k => $label)
            <option value="{{ $k }}" @selected($group === $k)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari kata…" autocomplete="off" enterkeyhint="search" class="flex-1 min-w-0 {{ $input }}">
    <button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">Cari</button>
</form>

<div data-live-target="list">
@forelse ($logs as $l)
    <div class="bg-white border border-cream rounded-xl p-3 mb-2 text-sm">
        <div>{{ $l->description }}</div>
        <div class="text-xs text-espresso mt-1">
            {{ $l->created_at->format('d/m/Y H:i') }} · {{ $l->user?->name ?? 'sistem' }}
            · <span class="font-mono">{{ $l->action }}</span>
        </div>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📜</div>
        Belum ada catatan.
    </div>
@endforelse

<div class="flex justify-between mt-3 text-sm">
    @if ($logs->previousPageUrl()) <a href="{{ $logs->previousPageUrl() }}" class="bg-cream text-espresso px-4 py-2 rounded-lg">← Lebih baru</a> @else <span></span> @endif
    @if ($logs->hasMorePages()) <a href="{{ $logs->nextPageUrl() }}" class="bg-cream text-espresso px-4 py-2 rounded-lg">Lebih lama →</a> @endif
</div>
</div>
@endsection
