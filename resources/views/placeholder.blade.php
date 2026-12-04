@extends('layouts.app')
@section('title', $title . ' — OVI CAFE POS')

@section('content')
    <h2 class="text-xl font-bold mb-2">{{ $title }}</h2>
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">🚧</div>
        <p class="font-medium">Halaman ini sedang dibangun.</p>
        <p class="text-sm mt-1">Akan tersedia pada langkah {{ $step }}.</p>
    </div>
@endsection
