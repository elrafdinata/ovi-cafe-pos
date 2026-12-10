@extends('layouts.app')
@section('title', 'Akun — OVI CAFE POS')

@section('content')
@php $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2'; @endphp

<h2 class="text-xl font-bold mb-1">Akun saya</h2>
<p class="text-sm text-espresso mb-4">{{ auth()->user()->name }} · {{ auth()->user()->email }} · {{ auth()->user()->isOwner() ? 'Owner' : 'Karyawan' }}</p>

@if (session('must_change_password'))
<div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-3 text-sm mb-4">
    <b>Wajib:</b> akun ini masih memakai password bawaan. Ganti password di bawah dulu. Disarankan juga mengganti email login (kolom di bagian bawah halaman).
</div>
@endif

<form method="POST" action="{{ route('account.update') }}" class="bg-white border border-cream rounded-xl p-4 space-y-3">
    @csrf @method('PUT')
    <div class="font-medium">Ganti password</div>
    <div>
        <label class="block text-sm mb-1">Password lama</label>
        <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Password baru (minimal 8 karakter, ada huruf dan angka)</label>
        <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Ulangi password baru</label>
        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan password</button>
</form>

<form method="POST" action="{{ route('account.email') }}" class="bg-white border border-cream rounded-xl p-4 space-y-3 mt-4">
    @csrf @method('PUT')
    <div class="font-medium">Ganti email login</div>
    <div>
        <label class="block text-sm mb-1">Email baru</label>
        <input type="email" name="email" required value="{{ old('email', auth()->user()->email) }}" autocomplete="username" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Password saat ini (untuk konfirmasi)</label>
        <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
    </div>
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan email</button>
</form>
@endsection
