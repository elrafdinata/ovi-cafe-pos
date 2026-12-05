@extends('layouts.app')
@section('title', 'Akun — OVI CAFE POS')

@section('content')
@php $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2'; @endphp

<h2 class="text-xl font-bold mb-1">Akun saya</h2>
<p class="text-sm text-espresso mb-4">{{ auth()->user()->name }} · {{ auth()->user()->email }} · {{ auth()->user()->isOwner() ? 'Owner' : 'Karyawan' }}</p>

<form method="POST" action="{{ route('account.update') }}" class="bg-white border border-cream rounded-xl p-4 space-y-3">
    @csrf @method('PUT')
    <div class="font-medium">Ganti password</div>
    <div>
        <label class="block text-sm mb-1">Password lama</label>
        <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Password baru (minimal 8 karakter)</label>
        <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Ulangi password baru</label>
        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan password</button>
</form>
@endsection
