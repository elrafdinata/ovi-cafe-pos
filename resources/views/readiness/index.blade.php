@extends('layouts.app')
@section('title', 'Kesiapan Rilis — OVI CAFE POS')

@section('content')
@php
    $icon  = ['ok' => '✅', 'warn' => '⚠️', 'fail' => '⛔'];
    $style = ['ok' => 'border-green-200', 'warn' => 'border-yellow-300', 'fail' => 'border-red-300 bg-red-50'];
    $total = count($checks);
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Kesiapan rilis</h2>
    <a href="{{ route('settings') }}" class="text-sm text-espresso underline">← Pengaturan</a>
</div>

<div class="bg-cream rounded-xl p-4 mb-4">
    <div class="flex justify-between text-sm mb-2">
        <span><b>{{ $ok }}</b> dari {{ $total }} siap</span>
        <span>
            @if ($fail) <span class="text-red-700 font-semibold">{{ $fail }} wajib diperbaiki</span> @endif
            @if ($warn) <span class="text-yellow-800 ml-2">{{ $warn }} perlu diperiksa</span> @endif
        </span>
    </div>
    <div class="h-2 bg-white rounded-full overflow-hidden">
        <div class="h-2 bg-caramel" style="width: {{ $total ? round($ok / $total * 100) : 0 }}%"></div>
    </div>
    <p class="text-xs text-espresso mt-2">Pemeriksaan ini otomatis dan hanya membantu. Tanda ⚠️ bukan selalu masalah — baca keterangannya dan putuskan sendiri.</p>
</div>

@foreach ($checks as $c)
    <div class="bg-white border {{ $style[$c['level']] }} rounded-xl p-3 mb-2">
        <div class="flex gap-2">
            <div class="text-lg leading-none">{{ $icon[$c['level']] }}</div>
            <div class="min-w-0 flex-1">
                <div class="font-semibold text-sm">{{ $c['title'] }}</div>
                <div class="text-xs text-espresso mt-0.5">{{ $c['detail'] }}</div>
                @if ($c['url'] && $c['level'] !== 'ok')
                    <a href="{{ $c['url'] }}" class="inline-block mt-2 text-xs bg-cream text-espresso px-3 py-1 rounded-lg">{{ $c['linkText'] }}</a>
                @endif
            </div>
        </div>
    </div>
@endforeach
@endsection
