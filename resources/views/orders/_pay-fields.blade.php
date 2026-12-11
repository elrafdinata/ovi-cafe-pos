{{-- Isi pembayaran (dipakai di detail pesanan dan lembar "Bayar" di daftar pesanan). Harus berada di dalam x-data="oviPay(...)" --}}
<input type="hidden" name="method" x-bind:value="method">

<div class="grid grid-cols-3 gap-2 mb-3 text-sm">
    <button type="button" x-on:click="method = 'CASH'"
            x-bind:class="method === 'CASH' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'" class="rounded-lg py-2">Tunai</button>
    <button type="button" x-on:click="method = 'QRIS'"
            x-bind:class="method === 'QRIS' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'" class="rounded-lg py-2">QRIS</button>
    <button type="button" x-on:click="method = 'TRANSFER'"
            x-bind:class="method === 'TRANSFER' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'" class="rounded-lg py-2">Transfer</button>
</div>

<div x-show="method === 'CASH'" class="mb-3">
    <input type="number" name="received" x-model="received" min="0" inputmode="numeric" placeholder="Uang diterima"
           class="w-full rounded-lg border border-cream bg-white px-3 py-3 text-lg mb-2">
    <div class="flex flex-wrap gap-2 mb-2">
        <template x-for="a in quick" x-bind:key="a">
            <button type="button" x-on:click="received = a" class="bg-cream text-espresso text-sm px-3 py-2 rounded-lg"
                    x-text="a === total ? 'Uang pas' : rp(a)"></button>
        </template>
    </div>
    <div class="text-sm">Kembalian: <b x-text="rp(change)"></b></div>
</div>

<div x-show="method === 'QRIS'" class="mb-3 text-sm bg-cream rounded-lg p-3">
    <div x-text="qris || 'Minta pelanggan membayar via QRIS, lalu pastikan pembayaran sudah masuk.'"></div>
    <div class="text-xs text-espresso mt-1">Tekan tombol konfirmasi setelah pembayaran terkonfirmasi.</div>
</div>
<div x-show="method === 'TRANSFER'" class="mb-3 text-sm bg-cream rounded-lg p-3">
    <div x-text="transfer || 'Minta pelanggan transfer, lalu pastikan dana sudah masuk.'"></div>
    <div class="text-xs text-espresso mt-1">Tekan tombol konfirmasi setelah dana terkonfirmasi.</div>
</div>

<button type="submit" x-bind:disabled="!canPay" x-bind:class="canPay ? 'bg-caramel' : 'bg-gray-300'"
        class="w-full text-white font-semibold rounded-lg py-3">
    <span x-show="!busy">Konfirmasi pembayaran · <span x-text="rp(total)"></span></span>
    <span x-show="busy">Menyimpan…</span>
</button>
