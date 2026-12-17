@extends('layouts.app')
@section('title', $order->order_number . ' — OVI CAFE POS')

@section('content')
<script>if (window.top !== window.self) { document.documentElement.classList.add('ovi-embed'); }</script>
@php
    $canManage  = auth()->user()->can_do('orders.manage');
    $isActive   = in_array($order->status, \App\Services\OrderWorkflow::ACTIVE, true);
    $payment    = $order->payments->last();
    $openDialog = request()->boolean('print');
    $input      = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $cfg = [
        'dlg'        => $openDialog,
        'paid'       => (bool) session('paid_ok') && ! $openDialog,   // Langkah 10: jendela "Pembayaran berhasil"
        'escposUrl'  => url('/app/orders/' . $order->id . '/escpos') . '/',
        'printUrl'   => url('/app/orders/' . $order->id . '/print') . '/',
        'logUrl'     => route('orders.print.log', $order),
        'printersUrl'=> route('printers'),
        'dari'       => max(0, (int) request()->query('dari', 0)),   // Langkah 8t: KOT tambahan
        'label'      => request()->boolean('label') && ! $openDialog,   // Langkah 14b: dari Kasir, langsung cetak label
        'labelCount' => (int) ($labelCount ?? 0),
    ];
@endphp

<script>
function orderShow(cfg) {
    return {
        dlg: cfg.dlg, paid: cfg.paid, busy: false, msg: '', err: '',
        payMethod: 'CASH', received: '',

        init() {
            // Langkah 14b: tombol "Cetak label" di jendela sukses Kasir membuka halaman ini dengan ?label=1
            if (cfg.label) {
                this.dlg = true;
                if (cfg.labelCount > 0) { this.go(['LABEL'], 'label'); }
                else { this.err = 'Pesanan ini tidak berisi minuman berlabel, jadi tidak ada label yang dicetak.'; }
            }
        },

        async log(docs, result) {
            try {
                await fetch(cfg.logUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ docs: docs, result: result })
                });
            } catch (e) {}
        },

        async go(docs, page) {
            if (this.busy) return;
            this.busy = true; this.msg = ''; this.err = '';

            // Di aplikasi HP: kirim langsung ke printer Bluetooth
            if (window.OviPrint && window.OviPrint.hasBridge()) {
                try {
                    const res = await fetch(cfg.escposUrl + page + (cfg.dari ? '?dari=' + cfg.dari : ''), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyiapkan data cetak.');

                    let allOk = true;
                    for (const job of data.jobs) {
                        const kind = job.doc === 'KOT' ? 'kot' : (job.doc === 'LABEL' ? 'label' : 'receipt');
                        const r = await window.OviPrint.call('print', { kind: kind, data: job.data });
                        await this.log([job.doc], r.ok ? 'PRINTED' : 'FAILED');
                        if (!r.ok) { allOk = false; this.err = r.message || r.error || 'Gagal mencetak.'; break; }
                    }
                    if (allOk) this.msg = 'Berhasil dikirim ke printer.';
                } catch (e) {
                    this.err = e.message || 'Gagal mencetak.';
                }
                this.busy = false;
                return;
            }

            // Di browser komputer: halaman cetak
            await this.log(docs, 'REQUESTED');
            window.location = cfg.printUrl + page + '?auto=1' + (cfg.dari ? '&dari=' + cfg.dari : '');
        }
    };
}
</script>

<div x-data="orderShow(@js($cfg))" x-cloak>

    <div class="flex items-center justify-end gap-2 mb-2" style="flex-wrap:wrap">
        @if ($canManage && $order->payment_status === 'UNPAID' && in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY'], true) && ! $order->voucher_id)
            {{-- tambah-24 --}}
            @if (auth()->user()->can_do('pos.use'))
                <a href="{{ route('pos') }}?tambah={{ $order->id }}" target="_top" class="bg-caramel text-white font-semibold text-sm px-4 py-2 rounded-lg"
                   style="border:2px solid transparent">➕ Tambah pesanan</a>
            @endif
            <a href="{{ route('orders.edit', $order) }}" class="bg-cream text-espresso font-semibold text-sm px-4 py-2 rounded-lg"
               style="border:2px solid currentColor">✏️ Ubah pesanan</a>
            @if ((int) $order->items->sum('qty') >= 2)
                <a href="{{ route('orders.split', $order) }}" class="bg-cream text-espresso font-semibold text-sm px-4 py-2 rounded-lg"
                   style="border:2px solid currentColor">✂️ Pisah bill</a>
            @endif
        @endif
        <button type="button" x-on:click="dlg = true" class="bg-espresso text-cream text-sm px-4 py-2 rounded-lg">🖨 Cetak</button>
    </div>

    <div class="bg-white border border-cream rounded-xl p-4 mb-3">
        <div class="flex justify-between items-start">
            <div class="text-xl font-bold">{{ $order->order_number }}</div>
            <div class="text-xs text-espresso text-right">{{ $order->created_at->format('d/m/Y H:i') }}</div>
        </div>
        <div class="flex gap-1 my-2">
            <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::statusClass($order->status) }}">{{ \App\Support\Label::status($order->status) }}</span>
            <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::paymentClass($order->payment_status) }}">{{ \App\Support\Label::payment($order->payment_status) }}</span>
        </div>
        <div class="text-sm text-espresso space-y-0.5">
            <div>{{ \App\Support\Label::service($order->service_type) }}@if ($order->table) · {{ $order->table->label }} @endif</div>
            @if ($order->customer_name || $order->customer_phone)
                <div>Pelanggan: {{ $order->customer_name }} {{ $order->customer_phone }}</div>
            @endif
            @if ($order->delivery_address) <div>Alamat: {{ $order->delivery_address }}</div> @endif
            @if ($order->voucher_code) <div>Voucher: <b>{{ $order->voucher_code }}</b></div> @endif
            @if ($order->notes) <div style="white-space:pre-line">Catatan: {{ $order->notes }}</div> @endif
            @if ($order->creator) <div>Kasir: {{ $order->creator->name }}</div> @endif
            @if ($order->cancel_reason)
                @php
                    $mergedTo = str_starts_with($order->cancel_reason, 'Disatukan ke ')
                        ? \App\Models\Order::where('order_number', trim(substr($order->cancel_reason, strlen('Disatukan ke '))))->first()
                        : null;
                @endphp
                <div class="text-red-700">Alasan batal: {{ $order->cancel_reason }}
                    @if ($mergedTo) · <a href="{{ route('orders.show', $mergedTo) }}" class="font-semibold underline">Buka {{ $mergedTo->order_number }}</a> @endif
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
        @foreach ($order->items as $it)
            <div class="p-3 flex justify-between gap-3">
                <div class="text-sm min-w-0">
                    <div class="font-semibold">{{ $it->qty }} × {{ $it->name_snapshot }}</div>
                    @if ($it->variant_snapshot) <div class="text-xs text-espresso">{{ $it->variant_snapshot }}</div> @endif
                    @if ($it->modifiers->count())
                        <div class="text-xs text-espresso">+ {{ $it->modifiers->pluck('name_snapshot')->implode(', ') }}</div>
                    @endif
                    @if ($it->notes) <div class="text-xs italic text-espresso">“{{ $it->notes }}”</div> @endif
                </div>
                <div class="text-sm font-bold text-espresso shrink-0">Rp {{ number_format($it->line_total, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    <div class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3">
        <div class="flex justify-between"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
        @if ($order->discount > 0)
            <div class="flex justify-between"><span>Diskon</span><span>− Rp {{ number_format($order->discount, 0, ',', '.') }}</span></div>
        @endif
        @if ($order->service_charge > 0)
            <div class="flex justify-between"><span>Service</span><span>Rp {{ number_format($order->service_charge, 0, ',', '.') }}</span></div>
        @endif
        @if ($order->tax > 0)
            <div class="flex justify-between"><span>Pajak</span><span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span></div>
        @endif
        <div class="flex justify-between text-lg font-bold pt-1 border-t border-white">
            <span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
        </div>
        @if ($payment)
            <div class="flex justify-between text-xs text-espresso pt-1">
                <span>Dibayar via {{ \App\Support\Label::method($payment->method) }}</span>
                <span>
                    Rp {{ number_format($payment->received, 0, ',', '.') }}
                    @if ($payment->change_amount > 0) · kembali Rp {{ number_format($payment->change_amount, 0, ',', '.') }} @endif
                </span>
            </div>
        @endif
    </div>

    @if ($canManage)
        {{-- Pindah status --}}
        @if (in_array('CONFIRMED', $next, true))
            <div class="space-y-2 mb-3">
                @foreach (['CONFIRMED'] as $to)
                    <form method="POST" action="{{ route('orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="to" value="{{ $to }}">
                        <button class="w-full font-semibold rounded-lg py-3 {{ $loop->first ? 'bg-caramel text-white' : 'bg-espresso text-cream text-sm' }}">
                            {{ \App\Support\Label::action($to) }}
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

        {{-- Tandai lunas (tampilan sama dengan kasir: Langkah 8s) --}}
        @if ($order->payment_status === 'UNPAID' && $order->status !== 'CANCELLED' && $canManage)
            <script src="{{ asset('js/ovi-pay.js') }}?v={{ filemtime(public_path('js/ovi-pay.js')) }}"></script>
            <form method="POST" action="{{ route('orders.pay', $order) }}" class="bg-white border border-cream rounded-xl p-3 mb-3"
                  x-data="oviPay(@js(['total' => (int) $order->total, 'qris' => (string) \App\Models\Setting::get('qris_note', ''), 'transfer' => (string) \App\Models\Setting::get('transfer_note', '')]))"
                  x-on:submit="submit($event)">
                @csrf
                <div class="font-medium mb-2">Bayar pesanan ini</div>
                @include('orders._pay-fields')
            </form>
        @endif

        {{-- Batalkan --}}
        @if ($isActive || $order->canVoid())
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2"
                  onsubmit="return confirm('Batalkan pesanan ini?{{ $order->payment_status === 'PAID' ? ' Pesanan sudah dibayar: kembalikan uang ke pelanggan.' : '' }}')">
                @csrf
                <div class="font-medium text-red-700">Batalkan pesanan</div>
                <input type="text" name="reason" required maxlength="150" placeholder="Alasan pembatalan *" class="{{ $input }}">
                <button class="w-full bg-red-100 text-red-700 rounded-lg py-2 text-sm">Batalkan</button>
            </form>
        @endif
    @endif

    {{-- Riwayat --}}
    <div class="bg-white border border-cream rounded-xl p-3 mb-3">
        <div class="font-medium mb-2 text-sm">Riwayat status</div>
        @foreach ($order->statusHistories as $h)
            <div class="text-xs text-espresso mb-1">
                {{ $h->created_at->format('d/m H:i') }} ·
                {{ $h->from_status ? \App\Support\Label::status($h->from_status) . ' → ' : '' }}<b>{{ \App\Support\Label::status($h->to_status) }}</b>
                @if ($h->user) · {{ $h->user->name }} @endif
                @if ($h->reason) · “{{ $h->reason }}” @endif
            </div>
        @endforeach
    </div>

    {{-- Pembayaran berhasil (Langkah 10): sama seperti jendela sukses di Kasir --}}
    <div x-show="paid" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-warm rounded-2xl p-6 w-full max-w-sm text-center">
            <div class="text-5xl mb-2">✅</div>
            <div class="text-lg font-bold">Pembayaran berhasil</div>
            <div class="text-2xl font-bold text-caramel my-1">{{ $order->order_number }}</div>
            <div class="text-sm">Total Rp {{ number_format($order->total, 0, ',', '.') }}</div>
            <div class="text-sm">Status: <b>Lunas</b>@if ($payment) · {{ \App\Support\Label::method($payment->method) }}@endif</div>
            @if ($payment && $payment->change_amount > 0)
                <div class="text-lg mt-2">Kembalian: <b>Rp {{ number_format($payment->change_amount, 0, ',', '.') }}</b></div>
            @endif
            <button type="button" x-on:click="paid = false; dlg = true"
                    class="block w-full bg-espresso text-cream text-center font-semibold rounded-lg py-3 mt-4">🖨 Cetak struk / KOT</button>
            {{-- Langkah 14b: label stiker minuman langsung dari jendela sukses --}}
            @if (($labelCount ?? 0) > 0)
                <button type="button" x-on:click="paid = false; dlg = true; go(['LABEL'], 'label')"
                        class="block w-full bg-deep text-cream text-center font-semibold rounded-lg py-3 mt-2">🏷 Cetak label minuman ({{ $labelCount }})</button>
            @endif
            @if (auth()->user()->can_do('pos.use'))
                <a href="{{ route('pos') }}" target="_top" class="block w-full bg-caramel text-white text-center font-semibold rounded-lg py-3 mt-2">Pesanan baru</a>
            @endif
            {{-- Tombol outline (gaya inline agar tidak bergantung tw.css; serasi dengan tombol Kasir 8x/8y) --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.5rem">
                <button type="button" x-on:click="paid = false" class="text-espresso font-semibold text-center"
                        style="border:2px solid currentColor;background:transparent;border-radius:.75rem;padding:.8rem .5rem;font-size:.95rem">Tutup</button>
                <a href="{{ route('orders') }}" target="_top" class="text-espresso font-semibold text-center"
                   style="display:block;border:2px solid currentColor;background:transparent;border-radius:.75rem;padding:.8rem .5rem;font-size:.95rem">Daftar pesanan</a>
            </div>
        </div>
    </div>

    {{-- Dialog cetak --}}
    <div x-show="dlg" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="dlg = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-sm"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="text-lg font-bold mb-1">Cetak apa?</div>
            <div class="text-sm text-espresso mb-3">{{ $order->order_number }}</div>
            @if (request()->query('dari'))
                <div class="text-sm bg-cream text-espresso rounded-lg p-2 mb-3">Pesanan ini baru ditambah. <b>KOT (dapur)</b> hanya berisi item tambahan.</div>
            @endif
            <div class="space-y-2">
                <button type="button" x-on:click="go(['RECEIPT'], 'receipt')" x-bind:disabled="busy"
                        class="w-full bg-caramel text-white font-semibold rounded-lg py-3">🧾 Cetak struk</button>
                <button type="button" x-on:click="go(['KOT'], 'kot')" x-bind:disabled="busy"
                        class="w-full bg-espresso text-cream font-semibold rounded-lg py-3">🍳 Cetak KOT (dapur)</button>
                @if (($labelCount ?? 0) > 0)
                    <button type="button" x-on:click="go(['LABEL'], 'label')" x-bind:disabled="busy"
                            class="w-full bg-deep text-cream font-semibold rounded-lg py-3">🏷 Cetak label minuman ({{ $labelCount }})</button>
                @elseif (($labelCats ?? 0) === 0)
                    <a href="{{ route('categories') }}" target="_top" class="block text-sm bg-cream text-espresso rounded-lg p-3">
                        🏷 <b>Label minuman belum aktif.</b> Centang “Cetak label stiker” pada kategori minuman di halaman <u>Kategori</u>.</a>
                @else
                    <div class="text-sm bg-cream text-espresso rounded-lg p-3">🏷 Pesanan ini tidak berisi minuman, jadi tidak ada label.</div>
                @endif
                <div x-show="busy" class="text-sm text-center text-espresso">Mengirim ke printer…</div>
                <div x-show="msg" class="text-sm bg-green-100 text-green-800 rounded-lg p-2" x-text="msg"></div>
                <div x-show="err" class="text-sm bg-red-100 text-red-800 rounded-lg p-2">
                    <span x-text="err"></span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.75rem;padding-top:.75rem;border-top:1px solid rgba(75,46,32,.14)">
                    <a href="{{ route('printers') }}" target="_top"
                       style="display:flex;align-items:center;justify-content:center;gap:.45rem;min-height:46px;border-radius:.75rem;background:#F3E9DC;color:#4B2E20;font-weight:700;font-size:.875rem">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                        Atur printer
                    </a>
                    <button type="button" x-on:click="dlg = false" class="ovi-plain"
                            style="display:flex;align-items:center;justify-content:center;gap:.45rem;min-height:46px;border-radius:.75rem;border:1.5px solid #4B2E20;background:#fff;color:#4B2E20;font-weight:700;font-size:.875rem">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
