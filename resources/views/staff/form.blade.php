@extends('layouts.app')
@section('title', ($user->exists ? 'Ubah Karyawan' : 'Karyawan Baru') . ' — OVI CAFE POS')

@section('content')
@php
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $checked = old('permissions', $user->permissions ?? []);
    $isActive = count(old()) ? (bool) old('is_active') : (bool) $user->is_active;
@endphp

<div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-bold">{{ $user->exists ? 'Ubah Karyawan' : 'Karyawan Baru' }}</h2>
    <a href="{{ route('staff') }}" class="text-sm text-espresso underline">← Kembali</a>
</div>

<form method="POST" action="{{ $user->exists ? route('staff.update', $user) : route('staff.store') }}" class="space-y-4">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div>
        <label class="block text-sm font-medium mb-1">Nama *</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="80" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Email (untuk login) *</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="120" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">Nomor HP</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm font-medium mb-1">
            {{ $user->exists ? 'Password baru (kosongkan jika tidak diganti)' : 'Password (minimal 8 karakter) *' }}
        </label>
        <input type="text" name="password" autocomplete="off" minlength="8" maxlength="100"
               @if (! $user->exists) required @endif class="{{ $input }}">
        <p class="text-xs text-espresso mt-1">Catat password ini dan berikan ke karyawan. Karyawan bisa menggantinya sendiri lewat tombol "Akun".</p>
    </div>

    <div class="bg-cream rounded-xl p-3">
        <div class="font-medium mb-2">Izin akses</div>
        @foreach ($permissions as $key => $label)
            <label class="flex items-start gap-2 py-1 text-sm">
                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="mt-1" @checked(in_array($key, $checked, true))>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>

    @if ($user->exists)
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked($isActive)> Akun aktif (bisa masuk)
        </label>
    @endif

    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan</button>
</form>
@endsection
