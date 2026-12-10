@extends('layouts.app')
@section('title', ($user->exists ? 'Ubah Karyawan' : 'Karyawan Baru') . ' — OVI CAFE POS')

@section('content')
@php
    $input = 'w-full h-11 rounded-xl border border-cream bg-white px-3';
    $validKeys = array_keys($permissions);
    $rawChecked = array_values(array_unique(old('permissions', $user->permissions ?? [])));
    $unknownCount = count(array_diff($rawChecked, $validKeys));          // izin lama yang sudah tidak dipakai
    $checked = \App\Support\Permissions::normalize($rawChecked);
    $isActive = count(old()) ? (bool) old('is_active') : (bool) $user->is_active;

    $presets = [
        ['name' => 'Kasir',            'desc' => 'Kasir, pesanan, meja, shift',     'keys' => \App\Support\Permissions::normalize(\App\Support\Permissions::cashierDefault())],
        ['name' => 'Kasir + Laporan',  'desc' => 'Kasir ditambah laporan penjualan', 'keys' => \App\Support\Permissions::normalize(array_merge(\App\Support\Permissions::cashierDefault(), ['reports.sales.view']))],
        ['name' => 'Semua izin',       'desc' => 'Semua fitur selain keuangan',     'keys' => $validKeys],
    ];
    $cfg = [
        'sel'      => $checked,
        'all'      => $validKeys,
        'locked'   => \App\Support\Permissions::alwaysOn(),
        'requires' => \App\Support\Permissions::requires(),
        'presets'  => array_column($presets, 'keys'),
    ];
@endphp

<h2 class="text-xl font-bold mb-4">{{ $user->exists ? 'Ubah karyawan' : 'Karyawan baru' }}</h2>

<form method="POST" action="{{ $user->exists ? route('staff.update', $user) : route('staff.store') }}" class="space-y-4"
      x-data="staffForm(@js($cfg))">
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

    {{-- ===== Izin akses ===== --}}
    <div class="bg-white border border-cream rounded-2xl p-4">
        <div class="flex items-center justify-between gap-2">
            <div class="font-semibold">Izin akses</div>
            <span class="text-xs font-semibold rounded-full px-2.5 py-1 bg-cream text-espresso"><span x-text="sel.length"></span> dari {{ count($permissions) }} aktif</span>
        </div>
        <p class="text-xs text-espresso/70 mt-1">Pilih paket cepat, lalu atur satu per satu bila perlu. Keuangan, pengaturan, dan karyawan hanya untuk Owner.</p>

        @if ($unknownCount > 0)
            <div class="mt-3 text-xs rounded-xl bg-yellow-50 border border-yellow-200 text-yellow-900 p-3">
                {{ $unknownCount }} izin lama yang sudah tidak dipakai akan dibuang saat disimpan.
            </div>
        @endif

        {{-- Paket cepat --}}
        <div class="grid grid-cols-3 gap-2 mt-3">
            @foreach ($presets as $i => $p)
                <button type="button" x-on:click="preset({{ $i }})"
                        x-bind:class="presetIdx === {{ $i }} ? 'border-caramel bg-cream ring-2 ring-caramel/30' : 'border-cream bg-white'"
                        class="ovi-plain text-left rounded-xl border p-2.5 min-h-[72px]">
                    <span class="block text-[13px] font-bold leading-tight">{{ $p['name'] }}</span>
                    <span class="block text-[11px] text-espresso/65 leading-snug mt-1">{{ $p['desc'] }}</span>
                </button>
            @endforeach
        </div>
        <div class="flex items-center justify-between mt-2 text-xs">
            <span class="text-espresso/70" x-show="presetIdx === -1">Pengaturan khusus</span>
            <span class="text-espresso/70" x-show="presetIdx !== -1">Sesuai paket terpilih</span>
            <button type="button" x-on:click="clearAll()" class="ovi-plain text-red-700 font-medium px-2 py-1">Kosongkan semua</button>
        </div>

        {{-- Per fitur --}}
        @foreach (\App\Support\Permissions::groups() as $section => $features)
            <div class="mt-4">
                <div class="text-[11px] uppercase tracking-wide text-espresso/50 mb-2">{{ $section }}</div>
                <div class="space-y-2.5">
                    @foreach ($features as $feat)
                        @php $keys = $feat['keys']; $locked = in_array($keys[0], \App\Support\Permissions::alwaysOn(), true); @endphp
                        <div class="rounded-xl border border-cream overflow-hidden">
                            <div class="flex items-center justify-between gap-2 bg-cream/60 px-3 py-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold leading-tight">{{ $feat['title'] }}</div>
                                    <div class="text-[11px] text-espresso/65 leading-snug">{{ $feat['desc'] }}</div>
                                </div>
                                @unless ($locked)
                                    <button type="button" x-on:click="toggleGroup(@js($keys))"
                                            class="ovi-plain shrink-0 text-xs font-semibold text-espresso bg-white border border-cream rounded-full px-3 h-8"
                                            x-text="groupOn(@js($keys)) ? 'Matikan' : 'Aktifkan'"></button>
                                @endunless
                            </div>
                            <div class="divide-y divide-cream px-3">
                                @foreach ($keys as $key)
                                    @php $needs = \App\Support\Permissions::requires()[$key] ?? []; @endphp
                                    <div class="flex items-center gap-3 py-2.5">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm leading-snug">{{ $permissions[$key] }}</div>
                                            @if ($locked)
                                                <div class="text-[11px] text-espresso/60 mt-0.5">Selalu aktif untuk semua karyawan</div>
                                            @elseif ($needs)
                                                <div class="text-[11px] text-espresso/60 mt-0.5">Otomatis ikut mengaktifkan: {{ collect($needs)->map(fn ($n) => lcfirst($permissions[$n]))->implode(', ') }}</div>
                                            @endif
                                        </div>
                                        <button type="button" role="switch" aria-label="{{ $permissions[$key] }}"
                                                x-bind:aria-checked="on('{{ $key }}') ? 'true' : 'false'"
                                                @if ($locked) disabled @else x-on:click="flip('{{ $key }}')" @endif
                                                x-bind:class="on('{{ $key }}') ? 'bg-caramel' : 'bg-espresso/20'"
                                                class="ovi-plain relative shrink-0 w-12 h-7 rounded-full transition-colors {{ $locked ? 'opacity-60' : '' }}">
                                            <span x-bind:class="on('{{ $key }}') ? 'translate-x-5' : 'translate-x-0'"
                                                  class="absolute top-0.5 left-0.5 w-6 h-6 rounded-full bg-white shadow transition-transform"></span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- nilai yang dikirim ke server --}}
        <template x-for="k in sel" x-bind:key="k"><input type="hidden" name="permissions[]" x-bind:value="k"></template>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <a href="{{ route('staff') }}" class="h-12 flex items-center justify-center rounded-xl bg-cream text-espresso font-medium">Batal</a>
        <button class="h-12 rounded-xl bg-caramel text-white font-semibold">Simpan</button>
    </div>
</form>
<script>
function staffForm(cfg) {
  return {
    sel: cfg.sel.slice(),
    pw: '',
    gen() { const c = 'abcdefghjkmnpqrstuvwxyz23456789'; let s = ''; for (let i = 0; i < 8; i++) s += c[Math.floor(Math.random() * c.length)]; this.pw = s; },
    on(k) { return this.sel.includes(k); },
    // Menyalakan izin ikut menyalakan prasyaratnya; mematikan izin ikut mematikan yang bergantung padanya.
    set(k, v) {
      if (cfg.locked.includes(k)) v = true;
      if (v) {
        if (!this.sel.includes(k)) this.sel.push(k);
        (cfg.requires[k] || []).forEach(n => this.set(n, true));
      } else {
        this.sel = this.sel.filter(x => x !== k);
        Object.keys(cfg.requires).forEach(d => { if (cfg.requires[d].includes(k)) this.set(d, false); });
      }
      this.sel = cfg.all.filter(x => this.sel.includes(x));
    },
    flip(k) { this.set(k, !this.on(k)); },
    groupOn(keys) { return keys.every(k => this.on(k)); },
    toggleGroup(keys) { const v = !this.groupOn(keys); keys.forEach(k => this.set(k, v)); },
    preset(i) { this.sel = cfg.all.filter(k => cfg.presets[i].includes(k)); },
    clearAll() { this.sel = cfg.locked.slice(); },
    get presetIdx() {
      const mine = this.sel.slice().sort().join('|');
      return cfg.presets.findIndex(p => p.slice().sort().join('|') === mine);
    }
  };
}
</script>
@endsection
