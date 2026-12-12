@extends('layouts.app')
@section('title', 'Atur Printer — OVI CAFE POS')

@section('content')
<script>
function printerPage(cfg) {
    return {
        bridge: false, loading: false, st: null, list: [], scanned: false, msg: '', err: '',

        async init() {
            this.bridge = !!(window.OviPrint && window.OviPrint.hasBridge());
            if (this.bridge) await this.refresh();
        },

        fail(r) { this.err = r.message || r.error || 'Terjadi kesalahan.'; },

        async refresh() {
            const r = await window.OviPrint.call('status');
            if (r.ok) { this.st = r; } else { this.fail(r); }
        },

        async scan() {
            this.msg = ''; this.err = ''; this.loading = true;
            const r = await window.OviPrint.call('list');
            this.loading = false;
            if (r.ok) { this.list = r.printers; this.scanned = true; } else { this.fail(r); }
        },

        async choose(kind, p) {
            this.msg = ''; this.err = '';
            const r = await window.OviPrint.call('select', { kind: kind, mac: p.mac, name: p.name });
            if (r.ok) {
                this.msg = p.name + ' dipilih sebagai printer ' + (kind === 'kot' ? 'KOT' : (kind === 'label' ? 'label' : 'struk')) + '.';
                await this.refresh();
            } else { this.fail(r); }
        },

        async test(kind) {
            this.msg = ''; this.err = ''; this.loading = true;
            try {
                const res = await fetch(cfg.testUrl + kind, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error('Gagal menyiapkan data tes.');
                const r = await window.OviPrint.call('print', { kind: kind, data: data.jobs[0].data });
                if (r.ok) { this.msg = 'Tes cetak dikirim. Periksa kertas printer.'; } else { this.fail(r); }
            } catch (e) { this.err = e.message || 'Gagal.'; }
            this.loading = false;
        }
    };
}
</script>

<div x-data="printerPage(@js($cfg))" x-cloak>
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-xl font-bold">Atur Printer</h2>
    </div>

    {{-- Ukuran kertas (Owner) --}}
    @if (auth()->user()->isOwner())
        <form method="POST" action="{{ route('printers.paper') }}" class="bg-white border border-cream rounded-xl p-3 mb-4 flex flex-wrap items-center gap-2">
            @csrf
            <label class="text-sm flex-1">Ukuran kertas printer
                <select name="paper" class="ml-2 rounded-lg border border-cream bg-white px-2 py-1">
                    <option value="58" @selected($paper === 58)>58 mm</option>
                    <option value="80" @selected($paper === 80)>80 mm</option>
                </select>
            </label>
            <label class="text-sm flex-1">Kertas label stiker
                <select name="label_paper" class="ml-2 rounded-lg border border-cream bg-white px-2 py-1">
                    <option value="58" @selected($labelPaper === 58)>58 mm</option>
                    <option value="80" @selected($labelPaper === 80)>80 mm</option>
                </select>
            </label>
            {{-- Langkah 14b: tampilan dan jarak label stiker --}}
            <div class="w-full border-t border-cream pt-2 mt-1 flex flex-wrap items-center gap-2">
                <label class="text-sm flex-1">Tampilan label
                    <select name="label_style" class="ml-2 rounded-lg border border-cream bg-white px-2 py-1">
                        <option value="full" @selected($labelStyle === 'full')>Seperti struk (contoh Owner)</option>
                        <option value="compact" @selected($labelStyle === 'compact')>Ringkas (stiker kecil)</option>
                    </select>
                </label>
                <label class="text-sm flex-1">Jarak antar label
                    <select name="label_feed" class="ml-2 rounded-lg border border-cream bg-white px-2 py-1">
                        @foreach (range(0, 8) as $n)
                            <option value="{{ $n }}" @selected($labelFeed === $n)>{{ $n }} baris</option>
                        @endforeach
                    </select>
                </label>
                <button class="bg-espresso text-cream text-sm px-3 py-2 rounded-lg">Simpan</button>
            </div>
            <p class="w-full text-xs text-espresso">Label <b>Seperti struk</b> panjang (logo, alamat, kasir, item). Untuk stiker kecil pilih <b>Ringkas</b>. Bila label keluar terpotong atau meleset dari stiker, ubah <b>Jarak antar label</b> (naikkan/turunkan 1 baris), lalu tekan <b>Tes label</b>.</p>
        </form>
    @else
        <p class="text-sm text-espresso mb-4">Ukuran kertas saat ini: struk <b>{{ $paper }} mm</b>, label <b>{{ $labelPaper }} mm</b> (diatur Owner).</p>
    @endif

    {{-- Tidak di dalam aplikasi HP --}}
    <div x-show="!bridge" class="bg-cream rounded-xl p-5 text-center text-espresso text-sm">
        <div class="text-3xl mb-2">📱</div>
        Pemilihan printer Bluetooth hanya bisa dilakukan dari <b>aplikasi OVI CAFE POS di HP Android</b>.
        <p class="mt-2 text-xs">Di komputer, struk dan KOT dicetak lewat dialog cetak browser.</p>
    </div>

    {{-- Di dalam aplikasi HP --}}
    <div x-show="bridge">
        <div x-show="msg" class="mb-3 bg-green-100 text-green-800 text-sm rounded-lg p-3" x-text="msg"></div>
        <div x-show="err" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="err"></div>

        <div class="bg-white border border-cream rounded-xl p-3 mb-3 text-sm">
            <div class="font-medium mb-2">Printer terpilih di HP ini</div>
            <template x-if="st">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>🧾 <b>Struk:</b>
                            <span x-text="st.receipt && st.receipt.name ? st.receipt.name : 'belum dipilih'"></span></div>
                        <button type="button" x-on:click="test('receipt')" x-bind:disabled="loading || !(st.receipt && st.receipt.mac)"
                                class="bg-cream text-espresso px-3 py-1 rounded-lg">Tes</button>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div>🍳 <b>KOT:</b>
                            <span x-text="st.kot && st.kot.name ? st.kot.name : 'belum dipilih'"></span></div>
                        <button type="button" x-on:click="test('kot')" x-bind:disabled="loading || !(st.kot && st.kot.mac)"
                                class="bg-cream text-espresso px-3 py-1 rounded-lg">Tes</button>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div>🏷 <b>Label:</b>
                            <span x-text="st.label && st.label.name ? st.label.name : 'belum dipilih'"></span></div>
                        <button type="button" x-on:click="test('label')" x-bind:disabled="loading || !(st.label && st.label.mac)"
                                class="bg-cream text-espresso px-3 py-1 rounded-lg">Tes</button>
                    </div>
                    <div class="text-xs text-espresso" x-show="!st.bluetooth">⚠ Bluetooth HP belum menyala.</div>
                </div>
            </template>
        </div>

        <div class="bg-cream rounded-xl p-3 text-xs text-espresso mb-3">
            <b>Sebelum memilih:</b> nyalakan printer, lalu <b>pasangkan (pair)</b> printer di
            Pengaturan → Bluetooth pada HP (biasanya kode PIN <code>0000</code> atau <code>1234</code>).
            Setelah itu printer akan muncul di daftar di bawah.
        </div>

        <button type="button" x-on:click="scan()" x-bind:disabled="loading"
                class="w-full bg-caramel text-white font-semibold rounded-lg py-3 mb-3">
            <span x-show="!loading">🔍 Cari printer yang sudah dipasangkan</span>
            <span x-show="loading">Memproses…</span>
        </button>

        <template x-for="p in list" x-bind:key="p.mac">
            <div class="bg-white border border-cream rounded-xl p-3 mb-2">
                <div class="font-semibold text-sm" x-text="p.name"></div>
                <div class="text-xs text-espresso mb-2" x-text="p.mac"></div>
                <div class="text-xs text-espresso mb-1">Jadikan printer:</div>
                <div class="grid grid-cols-3 gap-2 text-sm">
                    <button type="button" x-on:click="choose('receipt', p)" class="bg-espresso text-cream rounded-lg py-2">🧾 Struk</button>
                    <button type="button" x-on:click="choose('kot', p)" class="bg-cream text-espresso rounded-lg py-2">🍳 KOT</button>
                    <button type="button" x-on:click="choose('label', p)" class="bg-caramel text-white rounded-lg py-2">🏷 Label</button>
                </div>
            </div>
        </template>

        <div x-show="scanned && !list.length" class="bg-cream rounded-xl p-4 text-center text-sm text-espresso">
            Belum ada perangkat Bluetooth yang dipasangkan. Pasangkan printer di Pengaturan Bluetooth HP dulu.
        </div>
    </div>
</div>
@endsection
