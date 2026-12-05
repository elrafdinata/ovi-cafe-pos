@extends('layouts.app')
@section('title', 'Karyawan — OVI CAFE POS')

@section('content')
<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Karyawan</h2>
    <a href="{{ route('staff.create') }}" class="bg-caramel text-white font-semibold px-4 py-2 rounded-lg">+ Karyawan</a>
</div>

@forelse ($staff as $u)
    <div class="bg-white border border-cream rounded-xl p-3 mb-2 {{ $u->is_active ? '' : 'opacity-60' }}">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="font-semibold">{{ $u->name }}</div>
                <div class="text-xs text-espresso truncate">{{ $u->email }}@if ($u->phone) · {{ $u->phone }} @endif</div>
                <div class="text-xs text-espresso mt-1">{{ count($u->permissions ?? []) }} izin aktif</div>
            </div>
            <span class="text-xs rounded px-2 py-0.5 {{ $u->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div class="flex gap-2 mt-2 text-sm">
            <a href="{{ route('staff.edit', $u) }}" class="flex-1 text-center bg-cream text-espresso rounded-lg py-1">Ubah</a>
            <form method="POST" action="{{ route('staff.toggle', $u) }}" class="flex-1">
                @csrf
                <button class="w-full bg-deep text-cream rounded-lg py-1">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </div>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">👥</div>
        Belum ada karyawan.
    </div>
@endforelse
@endsection
