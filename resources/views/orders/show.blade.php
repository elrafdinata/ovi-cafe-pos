@extends('layouts.app')
@section('title', $order->order_number . ' — OVI CAFE POS')

@section('content')
@php
    $canManage  = auth()->user()->can_do('orders.manage');
    $isActive   = in_array($order->status, \App\Services\OrderWorkflow::ACTIVE, true);
    $payment    = $order->payments->last();
    $openDialog = request()->boolean('print');
    $input      = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $maxRound   = (int) $order->items->max('round') ?: 1;
    $kotRound   = request()->integer('round') ?: null;
    $canAddMore = auth()->user()->can_do('pos.use') && $order->payment_status === 'UNPAID'
                  && in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY'], true);
    $cfg = [
        'round'      => $kotRound,
        'dlg'        => $openDialog,
        'escposUrl'  => url('/app/orders/' . $order->id . '/escpos') . '/',
        'printUrl'   => url('/app/orders/' . $order->id . '/print') . '/',
        'logUrl'     => route('orders.print.log', $order),
        'printersUrl'=> route('printers'),
    ];
@endphp

<script>
function orderShow(cfg) {
    return {
        dlg: cfg.dlg, busy: false, msg: '', err: '',
        payMethod: 'CASH', received: '',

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
                    const res = await fetch(cfg.escposUrl + page + (cfg.round ? '?round=' + cfg.round : ''), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyiapkan data cetak.');

                    let allOk = true;
                    for (const job of data.jobs) {
                        const kind = job.doc === 'KOT' ? 'kot' : 'receipt';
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
            window.location = cfg.printUrl + page + '?auto=1' + (cfg.round ? '&round=' + cfg.round : '');
        }
    };
}
</script>

<div x-data="orderShow(@js($cfg))" x-cloak>

    <div class="flex items-center justify-end gap-2 mb-2">
        @if ($canAddMore)
            <a href="{{ route('pos', ['bill' => $order->id]) }}" class="bg-caramel text-white text-sm font-semibold px-4 py-2 rounded-lg">+ Tambah pesanan</a>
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
            @if ($order->notes) <div>Catatan: {{ $order->notes }}</div> @endif
            @if ($order->creator) <div>Kasir: {{ $order->creator->name }}</div> @endif
            @if ($order->cancel_reason) <div class="text-red-700">Alasan batal: {{ $order->cancel_reason }}</div> @endif
        </div>
    </div>

    <div class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
        @foreach ($order->items as $it)
            <div class="p-3 flex justify-between gap-3">
                <div class="text-sm min-w-0">
                    <div class="font-semibold">{{ $it->qty }} × {{ $it->name_snapshot }}
                        @if ($maxRound > 1) <span class="text-[10px] font-semibold bg-cream text-espresso rounded-full px-2 py-0.5 align-middle">Ronde {{ $it->round }}</span> @endif
                    </div>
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
        @if (count($next))
            <div class="space-y-2 mb-3">
                @foreach ($next as $to)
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

        {{-- Tandai lunas --}}
        @if ($order->payment_status === 'UNPAID' && $order->status !== 'CANCELLED')
            <form method="POST" action="{{ route('orders.pay', $order) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2">
                @csrf
                <div class="font-medium">Tandai lunas</div>
                <div class="grid grid-cols-3 gap-2 text-sm">
                    <label class="text-center"><input type="radio" name="method" value="CASH" x-model="payMethod" class="mr-1">Tunai</label>
                    <label class="text-center"><input type="radio" name="method" value="QRIS" x-model="payMethod" class="mr-1">QRIS</label>
                    <label class="text-center"><input type="radio" name="method" value="TRANSFER" x-model="payMethod" class="mr-1">Transfer</label>
                </div>
                <div x-show="payMethod === 'CASH'">
                    <input type="number" name="received" x-model="received" min="0" inputmode="numeric"
                           placeholder="Uang diterima (min. Rp {{ number_format($order->total, 0, ',', '.') }})" class="{{ $input }}">
                    <button type="button" x-on:click="received = {{ (int) $order->total }}"
                            class="mt-2 bg-cream text-espresso text-sm px-3 py-1 rounded-lg">Uang pas</button>
                </div>
                <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Konfirmasi pembayaran</button>
            </form>
        @endif

        {{-- Batalkan --}}
        @if ($isActive)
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

    {{-- Dialog cetak --}}
    <div x-show="dlg" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="dlg = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-sm"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="text-lg font-bold mb-1">Cetak apa?</div>
            <div class="text-sm text-espresso mb-3">{{ $order->order_number }}</div>
            <div class="space-y-2">
                <button type="button" x-on:click="go(['RECEIPT'], 'receipt')" x-bind:disabled="busy"
                        class="w-full bg-caramel text-white font-semibold rounded-lg py-3">🧾 Cetak struk</button>
                <button type="button" x-on:click="go(['KOT'], 'kot')" x-bind:disabled="busy"
                        class="w-full bg-espresso text-cream font-semibold rounded-lg py-3">🍳 Cetak KOT{{ $kotRound ? ' ronde ' . $kotRound : '' }} (dapur)</button>
                <button type="button" x-on:click="go(['RECEIPT','KOT'], 'both')" x-bind:disabled="busy"
                        class="w-full bg-cream text-espresso font-semibold rounded-lg py-3">Cetak keduanya</button>
                @if ($maxRound > 1)
                    <div class="text-xs text-espresso text-center">
                        KOT per ronde:
                        @for ($r = 1; $r <= $maxRound; $r++)
                            <a href="{{ route('orders.show', ['order' => $order->id, 'print' => 1, 'round' => $r]) }}" class="underline font-semibold px-1">{{ $r }}</a>
                        @endfor
                        @if ($kotRound) · <a href="{{ route('orders.show', ['order' => $order->id, 'print' => 1]) }}" class="underline">semua</a> @endif
                    </div>
                @endif
                <div x-show="busy" class="text-sm text-center text-espresso">Mengirim ke printer…</div>
                <div x-show="msg" class="text-sm bg-green-100 text-green-800 rounded-lg p-2" x-text="msg"></div>
                <div x-show="err" class="text-sm bg-red-100 text-red-800 rounded-lg p-2">
                    <span x-text="err"></span>
                </div>
                <a href="{{ route('printers') }}" class="block text-center text-sm text-espresso underline">Atur printer</a>
                <button type="button" x-on:click="dlg = false"
                        class="w-full text-espresso rounded-lg py-2 text-sm">Batal</button>
            </div>
        </div>
    </div>
</div>
@endsection
