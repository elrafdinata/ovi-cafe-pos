@extends('layouts.app')
@section('title', 'QR Meja — OVI CAFE POS')

@section('content')
<style>
    @media print {
        header, nav, .no-print { display: none !important; }
        body { background: #fff !important; padding: 0 !important; }
        main { max-width: none !important; padding: 0 !important; }
        .qr-card { break-inside: avoid; page-break-inside: avoid; border: 1px solid #000 !important; }
    }
</style>

<div class="no-print">
    <div class="flex items-center justify-between mb-2">
        <h2 class="text-xl font-bold">QR meja</h2>
        <a href="{{ route('tables') }}" class="text-sm text-espresso underline">← Meja</a>
    </div>
    <div class="bg-yellow-100 text-yellow-900 text-sm rounded-lg p-3 mb-3">
        QR ini berisi alamat server saat halaman dibuka: <b>{{ url('/') }}</b>.
        Untuk dicetak dan ditempel permanen, buka halaman ini <b>setelah aplikasi dipasang di domain kafe</b>,
        lalu cetak dari browser komputer (tombol di bawah).
    </div>
    <button type="button" onclick="window.print()" class="w-full bg-caramel text-white font-semibold rounded-lg py-3 mb-4">🖨 Cetak semua QR</button>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
    @forelse ($tables as $t)
        <div class="qr-card bg-white border border-cream rounded-xl p-4 text-center">
            <div class="font-bold text-lg mb-1">{{ $t->label }}</div>
            <div class="qr flex justify-center my-2" data-url="{{ url('/t/' . $t->qr_token) }}"></div>
            <div class="text-sm font-semibold">Scan untuk memesan</div>
            <div class="text-xs text-espresso">{{ \App\Models\Setting::get('store_name', 'OVI CAFE') }}</div>
        </div>
    @empty
        <div class="bg-cream rounded-xl p-6 text-center text-espresso col-span-full">Belum ada meja aktif.</div>
    @endforelse
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.querySelectorAll('.qr').forEach(function (el) {
        new QRCode(el, { text: el.dataset.url, width: 160, height: 160, correctLevel: QRCode.CorrectLevel.M });
    });
</script>
@endsection
