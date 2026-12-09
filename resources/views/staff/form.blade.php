@extends('layouts.app')
@section('title', ($user->exists ? 'Ubah Karyawan' : 'Karyawan Baru') . ' — OVI CAFE POS')

@section('content')
@php
    $input = 'w-full h-11 rounded-xl border border-cream bg-white px-3';
    $checked = array_values(old('permissions', $user->permissions ?? []));
    $isActive = count(old()) ? (bool) old('is_active') : (bool) $user->is_active;

    $sections = [
        'Operasional' => ['dashboard', 'pos', 'orders', 'tables', 'cash_shift'],
        'Katalog dan stok' => ['products', 'inventory', 'purchases'],
        'Bisnis' => ['reports'],
    ];
    $byGroup = collect($permissions)->groupBy(fn ($label, $key) => explode('.', $key)[0]);

    $presetKasir = \App\Support\Permissions::cashierDefault();
    $presetKasirLaporan = array_values(array_unique(array_merge($presetKasir, ['reports.sales.view'])));
    $presetSemua = array_keys($permissions);
@endphp

<h2 class="text-xl font-bold mb-4">{{ $user->exists ? 'Ubah karyawan' : 'Karyawan baru' }}</h2>

<form method="POST" action="{{ $user->exists ? route('staff.update', $user) : route('staff.store') }}" class="space-y-4"
      x-data="{ sel: @js($checked), pw: '', gen() { const c = 'abcdefghjkmnpqrstuvwxyz23456789'; let s = ''; for (let i = 0; i < 8; i++) s += c[Math.floor(Math.random() * c.length)]; this.pw = s; } }">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="bg-white border border-cream rounded-2xl p-4 space-y-3">
        <div class="font-semibold">Data akun</div>
        <div>
            <label class="block text-sm font-medium mb-1">Nama *</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="80" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Email (untuk masuk) *</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="120" autocapitalize="none" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Nomor HP</label>
            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">
                {{ $user->exists ? 'Password baru (kosongkan jika tidak diganti)' : 'Password (minimal 8 karakter) *' }}
            </label>
            <div class="flex gap-2">
                <input type="text" name="password" x-model="pw" autocomplete="off" autocapitalize="none" minlength="8" maxlength="100"
                       @if (! $user->exists) required @endif class="{{ $input }} min-w-0 flex-1">
                <button type="button" x-on:click="gen()" class="ovi-plain h-11 shrink-0 px-4 rounded-xl bg-cream text-espresso text-sm font-medium">Buat acak</button>
            </div>
            <p class="text-xs text-espresso/70 mt-1">Catat password ini dan berikan ke karyawan. Karyawan bisa menggantinya sendiri lewat menu Akun.</p>
        </div>
        @if ($user->exists)
            <label class="flex items-center gap-3 pt-1 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked($isActive)>
                <span>Akun aktif (boleh masuk)</span>
            </label>
        @endif
    </div>

    <div class="bg-white border border-cream rounded-2xl p-4">
        <div class="flex items-center justify-between gap-2 mb-1">
            <div class="font-semibold">Izin akses</div>
            <div class="text-xs text-espresso/70"><span x-text="sel.length"></span> dari {{ count($permissions) }} dipilih</div>
        </div>
        <p class="text-xs text-espresso/70 mb-2">Pilih paket cepat, lalu sesuaikan bila perlu.</p>
        <div class="flex gap-2 overflow-x-auto pb-2 text-sm">
            <button type="button" x-on:click="sel = @js($presetKasir)" class="ovi-plain shrink-0 px-4 h-10 rounded-full bg-cream text-espresso whitespace-nowrap">Kasir</button>
            <button type="button" x-on:click="sel = @js($presetKasirLaporan)" class="ovi-plain shrink-0 px-4 h-10 rounded-full bg-cream text-espresso whitespace-nowrap">Kasir + Laporan</button>
            <button type="button" x-on:click="sel = @js($presetSemua)" class="ovi-plain shrink-0 px-4 h-10 rounded-full bg-cream text-espresso whitespace-nowrap">Semua izin</button>
            <button type="button" x-on:click="sel = []" class="ovi-plain shrink-0 px-4 h-10 rounded-full bg-white border border-cream text-espresso whitespace-nowrap">Kosongkan</button>
        </div>

        @foreach ($sections as $title => $groupKeys)
            <div class="mt-3">
                <div class="text-[11px] uppercase tracking-wide text-espresso/50 mb-1">{{ $title }}</div>
                <div class="divide-y divide-cream">
                    @foreach ($groupKeys as $g)
                        @foreach (($byGroup[$g] ?? collect()) as $key => $label)
                            <label class="flex items-start gap-3 py-2.5 text-sm">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="mt-0.5 shrink-0" x-model="sel" @checked(in_array($key, $checked, true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-2 gap-2">
        <a href="{{ route('staff') }}" class="h-12 flex items-center justify-center rounded-xl bg-cream text-espresso font-medium">Batal</a>
        <button class="h-12 rounded-xl bg-caramel text-white font-semibold">Simpan</button>
    </div>
</form>
@endsection
