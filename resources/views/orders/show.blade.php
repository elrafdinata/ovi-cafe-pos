@extends('layouts.app')
@section('title', $order->order_number . ' — OVI CAFE POS')

@section('content')
@php
    $canManage  = auth()->user()->can_do('orders.manage');
    $isActive   = in_array($order->status, \App\Services\OrderWorkflow::ACTIVE, true);
    $paidSum    = $order->paidAmount();
    $due        = $order->remaining();
    $openBill   = in_array($order->payment_status, ['UNPAID', 'PARTIAL'], true) && $order->status !== 'CANCELLED';
    $canSplit   = $canManage && $order->payment_status === 'UNPAID' && $order->payments->isEmpty()
                  && in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY'], true)
                  && (int) $order->items->sum('qty') > 1;
    $splitItems = $order->items->map(fn ($it) => [
        'id'      => $it->id,
        'name'    => $it->name_snapshot,
        'variant' => $it->variant_snapshot,
        'qty'     => (int) $it->qty,
        'unit'    => (int) $it->unit_price,
        'move'    => 0,
    ])->values();
    $openDialog = request()->boolean('print');
    $input      = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $maxRound   = (int) $order->items->max('round') ?: 1;
    $kotRound   = request()->integer('round') ?: null;
    $canAddMore = auth()->user()->can_do('pos.use') && in_array($order->payment_status, ['UNPAID', 'PARTIAL'], true)
                  && in_array($order->status, ['CONFIRMED', 'PREPARING', 'READY'], true);
    $cfg = [
        'round'      => $kotRound,
        'dlg'        => $openDialog,
        'escposUrl'  => url('/app/orders/' . $order->id . '/escpos') . '/',
        'printUrl'   => url('/app/orders/' . $order->id . '/print') . '/',
        'logUrl'     => route('orders.print.log', $order),
        'printersUrl'=> route('printers'),
        'due'        => $due,
        'splitItems' => $splitItems,
    ];
@endphp

<script>
function orderShow(cfg) {
    return {
        dlg: cfg.dlg, busy: false, msg: '', err: '',
        payMethod: 'CASH', received: '', payMode: 'all', payAmount: '',
        splitOpen: false, splitItems: cfg.splitItems || [],

        rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
        get payNow() { return this.payMode === 'part' ? (Number(this.payAmount) || 0) : cfg.due; },
        get payLeft() { return Math.max(0, cfg.due - this.payNow); },
        get cashShort() { return this.payMethod === 'CASH' && this.received !== '' && Number(this.received) < this.payNow; },
        get canPay() { return this.payNow > 0 && this.payNow <= cfg.due && (this.payMethod !== 'CASH' || Number(this.received || 0) >= this.payNow); },
        get splitQty() { return this.splitItems.reduce((n, i) => n + i.move, 0); },
        get splitAll() { return this.splitItems.reduce((n, i) => n + i.qty, 0); },
        get splitSub() { return this.splitItems.reduce((n, i) => n + i.move * i.unit, 0); },
        get splitOk() { return this.splitQty >= 1 && this.splitQty < this.splitAll; },
        step(i, d) { i.move = Math.max(0, Math.min(i.qty, i.move + d)); },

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
        @if ($order->payments->count())
            <div class="pt-2 mt-1 border-t border-white space-y-1">
                @foreach ($order->payments as $pay)
                    <div class="flex justify-between text-xs text-espresso">
                        <span>{{ $pay->created_at->format('H:i') }} · {{ \App\Support\Label::method($pay->method) }}</span>
                        <span>
                            Rp {{ number_format($pay->amount, 0, ',', '.') }}
                            @if ($pay->change_amount > 0) · diterima Rp {{ number_format($pay->received, 0, ',', '.') }}, kembali Rp {{ number_format($pay->change_amount, 0, ',', '.') }} @endif
                        </span>
                    </div>
                @endforeach
                @if ($order->payment_status === 'PARTIAL')
                    <div class="flex justify-between font-bold text-amber-800 pt-1">
                        <span>Sisa tagihan</span><span>Rp {{ number_format($due, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if ($related->count())
        <div class="bg-white border border-cream rounded-xl p-3 mb-3">
            <div class="font-medium text-sm mb-1">Bill terkait (pisah bill)</div>
            @foreach ($related as $r)
                <a href="{{ route('orders.show', $r) }}" class="flex items-center justify-between gap-2 py-2 text-sm {{ $loop->first ? '' : 'border-t border-cream' }}">
                    <span class="min-w-0">
                        <span class="font-semibold">{{ $r->order_number }}</span>
                        <span class="text-[11px] rounded px-1.5 py-0.5 ml-1 {{ \App\Support\Label::statusClass($r->status) }}">{{ \App\Support\Label::status($r->status) }}</span>
                        <span class="text-[11px] rounded px-1.5 py-0.5 {{ \App\Support\Label::paymentClass($r->payment_status) }}">{{ \App\Support\Label::payment($r->payment_status) }}</span>
                    </span>
                    <span class="font-bold text-espresso shrink-0">Rp {{ number_format($r->total, 0, ',', '.') }} ›</span>
                </a>
            @endforeach
        </div>
    @endif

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

        {{-- Pembayaran (bayar semua sisa, atau sebagian / campur tunai + QRIS) --}}
        @if ($openBill)
            <form method="POST" action="{{ route('orders.pay', $order) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2">
                @csrf
                <div class="flex items-center justify-between">
                    <div class="font-medium">{{ $order->payment_status === 'PARTIAL' ? 'Lanjut bayar' : 'Pembayaran' }}</div>
                    <div class="text-xs text-espresso">Sisa tagihan <b>Rp {{ number_format($due, 0, ',', '.') }}</b></div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-sm">
                    <label class="text-center rounded-lg border py-2" x-bind:class="payMode === 'all' ? 'bg-espresso text-cream border-espresso' : 'border-cream'">
                        <input type="radio" value="all" x-model="payMode" class="sr-only">Bayar semua sisa
                    </label>
                    <label class="text-center rounded-lg border py-2" x-bind:class="payMode === 'part' ? 'bg-espresso text-cream border-espresso' : 'border-cream'">
                        <input type="radio" value="part" x-model="payMode" class="sr-only">Bayar sebagian
                    </label>
                </div>

                <div x-show="payMode === 'part'">
                    <input type="number" name="amount" x-model="payAmount" x-bind:disabled="payMode !== 'part'" min="1" max="{{ $due }}" inputmode="numeric"
                           placeholder="Jumlah dibayar sekarang (maks. Rp {{ number_format($due, 0, ',', '.') }})" class="{{ $input }}">
                    <div class="text-xs text-espresso mt-1" x-show="payNow > 0 && payNow < {{ $due }}">Sisa setelah ini: <b x-text="rp(payLeft)"></b></div>
                    <div class="text-xs text-red-700 mt-1" x-show="payNow > {{ $due }}">Jumlah melebihi sisa tagihan.</div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-sm">
                    <label class="text-center"><input type="radio" name="method" value="CASH" x-model="payMethod" class="mr-1">Tunai</label>
                    <label class="text-center"><input type="radio" name="method" value="QRIS" x-model="payMethod" class="mr-1">QRIS</label>
                    <label class="text-center"><input type="radio" name="method" value="TRANSFER" x-model="payMethod" class="mr-1">Transfer</label>
                </div>
                <div x-show="payMethod === 'CASH'">
                    <input type="number" name="received" x-model="received" min="0" inputmode="numeric"
                           x-bind:placeholder="'Uang diterima (min. ' + rp(payNow) + ')'" class="{{ $input }}">
                    <div class="flex items-center gap-2 mt-2">
                        <button type="button" x-on:click="received = payNow" class="bg-cream text-espresso text-sm px-3 py-1 rounded-lg">Uang pas</button>
                        <span class="text-xs text-red-700" x-show="cashShort">Uang kurang dari yang dibayar.</span>
                        <span class="text-xs text-espresso" x-show="received !== '' && !cashShort && Number(received) > payNow">Kembali <b x-text="rp(Number(received) - payNow)"></b></span>
                    </div>
                </div>
                <button x-bind:disabled="!canPay" class="w-full bg-caramel text-white font-semibold rounded-lg py-3 disabled:opacity-50"
                        x-text="payMode === 'part' ? 'Catat pembayaran sebagian' : 'Konfirmasi pembayaran'">Konfirmasi pembayaran</button>
            </form>
        @endif

        {{-- Pisah bill --}}
        @if ($canSplit)
            <button type="button" x-on:click="splitOpen = true" class="w-full bg-white border border-cream text-espresso font-semibold rounded-xl py-3 mb-3 text-sm">✂ Pisah bill</button>
        @endif

        {{-- Batalkan --}}
        @if ($isActive)
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="bg-white border border-cream rounded-xl p-3 mb-3 space-y-2"
                  onsubmit="return confirm('Batalkan pesanan ini?{{ in_array($order->payment_status, ['PAID', 'PARTIAL'], true) ? ' Sudah ada pembayaran Rp ' . number_format($paidSum, 0, ',', '.') . ': kembalikan uang ke pelanggan.' : '' }}')">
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

    {{-- Lembar pisah bill --}}
    @if ($canSplit)
        <div x-show="splitOpen" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="splitOpen = false">
            <form method="POST" action="{{ route('orders.split', $order) }}"
                  class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-md flex flex-col" style="max-height: 90vh; padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
                @csrf
                <div class="text-lg font-bold">Pisah bill</div>
                <div class="text-sm text-espresso mb-3">Atur jumlah item yang pindah ke bill baru. Sisanya tetap di bill ini. Tiap bill dibayar dan dicetak sendiri.</div>

                <div class="overflow-y-auto bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
                    <template x-for="it in splitItems" x-bind:key="it.id">
                        <div class="p-3 flex items-center justify-between gap-3">
                            <div class="min-w-0 text-sm">
                                <div class="font-semibold" x-text="it.name"></div>
                                <div class="text-xs text-espresso" x-text="(it.variant ? it.variant + ' · ' : '') + rp(it.unit) + ' × ' + it.qty"></div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" x-on:click="step(it, -1)" class="w-9 h-9 rounded-full bg-cream text-espresso text-lg font-bold leading-none">−</button>
                                <span class="w-10 text-center text-sm font-bold" x-text="it.move + '/' + it.qty"></span>
                                <button type="button" x-on:click="step(it, 1)" class="w-9 h-9 rounded-full bg-espresso text-cream text-lg font-bold leading-none">+</button>
                            </div>
                            <input type="hidden" x-bind:name="'moves[' + it.id + ']'" x-bind:value="it.move">
                        </div>
                    </template>
                </div>

                <div class="bg-cream rounded-xl p-3 text-sm mb-3">
                    <div class="flex justify-between"><span>Pindah ke bill baru</span><b x-text="splitQty + ' item · ' + rp(splitSub)"></b></div>
                    <div class="text-xs text-espresso mt-1">Diskon (bila ada) dibagi sebanding. Pajak/service dihitung ulang per bill.</div>
                    <div class="text-xs text-red-700 mt-1" x-show="splitQty > 0 && splitQty >= splitAll">Sisakan minimal satu item di bill ini.</div>
                </div>

                <button x-bind:disabled="!splitOk" class="w-full bg-caramel text-white font-semibold rounded-lg py-3 disabled:opacity-50">Pisahkan bill</button>
                <button type="button" x-on:click="splitOpen = false" class="w-full text-espresso rounded-lg py-2 text-sm mt-1">Batal</button>
            </form>
        </div>
    @endif

    {{-- Dialog cetak --}}
    <div x-show="dlg" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="dlg = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-sm"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="text-lg font-bold mb-1">Cetak apa?</div>
            <div class="text-sm text-espresso mb-3">{{ $order->order_number }}</div>
            <div class="space-y-2">
                @if ($openBill)
                    <button type="button" x-on:click="go(['BILL'], 'bill')" x-bind:disabled="busy"
                            class="w-full bg-white border border-caramel text-caramel font-semibold rounded-lg py-3">🧾 Cetak tagihan (sebelum bayar)</button>
                @endif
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
