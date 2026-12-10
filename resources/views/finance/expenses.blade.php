@extends('layouts.app')
@section('title', 'Pengeluaran — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $input = 'w-full h-11 rounded-xl border border-cream bg-white px-3';

    $prevMonth = $month->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonth = $month->copy()->addMonthNoOverflow()->format('Y-m');
    $canNext   = $month->lt(now()->startOfMonth());

    $byCat = $expenses->groupBy('expense_category_id')->map(fn ($g) => [
        'name' => $g->first()->category->name, 'total' => (int) $g->sum('amount'), 'n' => $g->count(),
    ])->sortByDesc('total')->values();
    $catMax = max(1, (int) $byCat->max('total'));

    if ($prevTotal > 0) {
        $pct = (int) round(abs($total - $prevTotal) / $prevTotal * 100);
        $cmp = $total === $prevTotal ? ['sama dengan bulan lalu', 'text-espresso/70']
             : ($total > $prevTotal ? ['naik ' . $pct . '% dari bulan lalu (' . $rp($prevTotal) . ')', 'text-red-700']
                                    : ['turun ' . $pct . '% dari bulan lalu (' . $rp($prevTotal) . ')', 'text-green-700']);
    } else {
        $cmp = [$total > 0 ? 'bulan lalu tidak ada pengeluaran' : '', 'text-espresso/70'];
    }
@endphp

<div x-data="{ cat: @js((string) old('expense_category_id', '')), src: @js(old('source', 'OTHER')), amt: @js((string) old('amount', '')), del: null, manage: false }">
    <h2 class="text-xl font-bold mb-3">Pengeluaran</h2>

    {{-- Form catat --}}
    <form method="POST" action="{{ route('finance.expenses.store') }}" class="bg-cream rounded-2xl p-4 mb-4 space-y-3">
        @csrf
        <div class="font-semibold">Catat pengeluaran</div>

        <div>
            <div class="text-xs text-espresso mb-1.5">Kategori</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($categories->where('is_active', true) as $c)
                    <button type="button" x-on:click="cat = '{{ $c->id }}'"
                            :class="cat === '{{ $c->id }}' ? 'bg-espresso text-cream' : 'bg-white text-espresso border border-cream'"
                            class="ovi-plain h-10 px-4 rounded-full text-sm">{{ $c->name }}</button>
                @endforeach
            </div>
            <input type="hidden" name="expense_category_id" :value="cat">
            @if ($categories->where('is_active', true)->isEmpty())
                <div class="text-xs text-red-700 mt-1">Belum ada kategori aktif. Tambahkan di bagian "Kelola kategori" di bawah.</div>
            @endif
        </div>

        <div>
            <input type="number" name="amount" x-model="amt" min="1" step="1" inputmode="numeric" required placeholder="Jumlah (Rp)" class="{{ $input }}">
            <div class="text-xs text-espresso h-4 mt-1" x-text="amt > 0 ? 'Rp ' + Number(amt).toLocaleString('id-ID') : ''"></div>
        </div>

        <input type="date" name="expense_date" required value="{{ old('expense_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $input }}">

        <div>
            <div class="text-xs text-espresso mb-1.5">Uang diambil dari</div>
            <div class="grid grid-cols-2 gap-2 text-sm font-medium">
                <button type="button" x-on:click="src = 'DRAWER'" @disabled(! $openShift)
                        :class="src === 'DRAWER' ? 'bg-espresso text-cream' : 'bg-white text-espresso border border-cream'"
                        class="ovi-plain h-11 rounded-xl {{ $openShift ? '' : 'opacity-40' }}">Kas laci</button>
                <button type="button" x-on:click="src = 'OTHER'"
                        :class="src === 'OTHER' ? 'bg-espresso text-cream' : 'bg-white text-espresso border border-cream'"
                        class="ovi-plain h-11 rounded-xl">Lainnya</button>
            </div>
            <input type="hidden" name="source" :value="src">
            <p class="text-xs text-espresso/80 mt-1.5" x-show="src === 'DRAWER'">Otomatis mengurangi uang di laci pada shift yang sedang terbuka.</p>
            <p class="text-xs text-espresso/80 mt-1.5" x-show="src === 'OTHER'">Uang pribadi Owner, transfer, dan sumber lain di luar laci kasir.</p>
            @unless ($openShift)
                <p class="text-xs text-red-700 mt-1">"Kas laci" mati karena tidak ada shift terbuka.</p>
            @endunless
        </div>

        <input type="text" name="note" maxlength="150" placeholder="Keterangan (opsional)" value="{{ old('note') }}" class="{{ $input }}">

        <button :disabled="!cat || !(amt > 0)" :class="(cat && amt > 0) ? '' : 'opacity-50'" class="w-full h-11 bg-caramel text-white font-semibold rounded-xl">Simpan pengeluaran</button>
    </form>

    {{-- Bulan --}}
    <div class="flex items-center justify-between gap-2 mb-3">
        <a href="{{ route('finance.expenses', ['month' => $prevMonth]) }}" class="h-11 w-11 flex items-center justify-center rounded-xl bg-cream text-espresso" aria-label="Bulan sebelumnya">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="font-semibold">{{ $month->translatedFormat('F Y') }}</div>
        @if ($canNext)
            <a href="{{ route('finance.expenses', ['month' => $nextMonth]) }}" class="h-11 w-11 flex items-center justify-center rounded-xl bg-cream text-espresso" aria-label="Bulan berikutnya">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
            </a>
        @else
            <span class="h-11 w-11"></span>
        @endif
    </div>

    {{-- Ringkasan --}}
    <div class="bg-espresso text-cream rounded-2xl p-4 mb-3">
        <div class="text-xs opacity-80">Total pengeluaran {{ $month->translatedFormat('F Y') }}</div>
        <div class="text-2xl font-bold mt-0.5">{{ $rp($total) }}</div>
        @if ($cmp[0] !== '')
            <div class="text-xs mt-1 {{ $cmp[1] === 'text-red-700' ? 'text-red-200' : ($cmp[1] === 'text-green-700' ? 'text-green-200' : 'opacity-80') }}">{{ $cmp[0] }}</div>
        @endif
    </div>

    @if ($byCat->isNotEmpty())
        <div class="bg-white border border-cream rounded-2xl p-4 mb-3">
            <div class="font-semibold mb-2">Per kategori</div>
            @foreach ($byCat as $row)
                <div class="py-1.5">
                    <div class="flex justify-between text-sm">
                        <span>{{ $row['name'] }} <span class="text-xs text-espresso/70">({{ $row['n'] }}×{{ $total > 0 ? ' · ' . round($row['total'] / $total * 100) . '%' : '' }})</span></span>
                        <span class="font-semibold">{{ $rp($row['total']) }}</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-cream mt-1 overflow-hidden"><div class="h-full rounded-full bg-caramel" style="width: {{ round($row['total'] / $catMax * 100) }}%"></div></div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Daftar --}}
    <div class="text-xs uppercase tracking-wide text-espresso/50 mb-1.5">Riwayat</div>
    @forelse ($expenses as $e)
        <div class="bg-white border border-cream rounded-xl p-3 mb-2 flex justify-between gap-3 items-start">
            <div class="min-w-0 text-sm">
                <div class="font-semibold">{{ $e->category->name }}</div>
                <div class="text-xs text-espresso">{{ $e->expense_date->format('d/m/Y') }} · {{ $e->source === 'DRAWER' ? 'kas laci' : 'lainnya' }}@if ($e->creator) · {{ $e->creator->name }} @endif</div>
                @if ($e->note) <div class="text-xs mt-0.5">{{ $e->note }}</div> @endif
            </div>
            <div class="text-right shrink-0">
                <div class="font-bold">{{ $rp($e->amount) }}</div>
                @if ($e->source === 'DRAWER')
                    <div class="text-[11px] text-espresso/50 pt-1">terkunci</div>
                @else
                    <button type="button" class="ovi-plain text-xs text-red-700 underline pt-1"
                            x-on:click="del = @js(['action' => route('finance.expenses.destroy', $e), 'text' => 'Hapus pengeluaran ' . $e->category->name . ' ' . $rp($e->amount) . ' tanggal ' . $e->expense_date->format('d/m/Y') . '?'])">Hapus</button>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-cream rounded-xl p-5 text-center text-sm text-espresso">Belum ada pengeluaran di bulan ini.</div>
    @endforelse
    @if ($expenses->contains('source', 'DRAWER'))
        <p class="text-xs text-espresso/60 mt-1">Pengeluaran dari kas laci terkunci karena sudah masuk hitungan kas shift. Koreksi lewat "Kas masuk" di menu Kas &amp; shift.</p>
    @endif

    {{-- Kelola kategori (dilipat) --}}
    <div class="bg-white border border-cream rounded-2xl mt-4 overflow-hidden">
        <button type="button" x-on:click="manage = !manage" class="ovi-plain w-full h-12 px-4 flex items-center justify-between text-sm font-semibold">
            <span>Kelola kategori biaya</span>
            <svg class="w-4 h-4 transition-transform" :class="manage ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div x-show="manage" x-cloak class="px-4 pb-4">
            <form method="POST" action="{{ route('finance.categories.store') }}" class="flex gap-2 mb-3">
                @csrf
                <input type="text" name="name" required maxlength="60" placeholder="Kategori baru" class="min-w-0 flex-1 {{ $input }}">
                <button class="h-11 px-5 bg-espresso text-cream rounded-xl text-sm font-medium">Tambah</button>
            </form>
            @foreach ($categories as $c)
                <form method="POST" action="{{ route('finance.categories.toggle', $c) }}" class="flex justify-between items-center py-1.5 text-sm {{ $c->is_active ? '' : 'opacity-60' }}">
                    @csrf
                    <span>{{ $c->name }} @unless ($c->is_active)<span class="text-xs text-espresso/60">(nonaktif)</span>@endunless</span>
                    <button class="ovi-plain h-9 px-3 rounded-lg text-xs {{ $c->is_active ? 'bg-cream text-espresso' : 'bg-espresso text-cream' }}">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            @endforeach
        </div>
    </div>

    {{-- Konfirmasi hapus --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-3" x-on:keydown.escape.window="del = null">
        <div class="absolute inset-0 bg-black/40" x-on:click="del = null"></div>
        <div class="relative w-full max-w-sm bg-white rounded-2xl p-5 shadow-xl">
            <div class="font-bold text-lg">Hapus pengeluaran?</div>
            <p class="text-sm text-espresso mt-1" x-text="del ? del.text : ''"></p>
            <div class="grid grid-cols-2 gap-2 mt-4 text-sm font-medium">
                <button type="button" x-on:click="del = null" class="ovi-plain h-11 rounded-xl bg-cream text-espresso">Batal</button>
                <form method="POST" :action="del ? del.action : ''">
                    @csrf @method('DELETE')
                    <button class="w-full h-11 rounded-xl bg-red-700 text-white">Ya, hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
