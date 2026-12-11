@extends('layouts.app')
@section('title', 'Pengaturan — OVI CAFE POS')

@section('content')
@php $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2'; @endphp

<h2 class="text-xl font-bold mb-3">Pengaturan toko</h2>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5 text-center text-sm">
    <a href="{{ route('readiness') }}" class="flex flex-col items-center gap-2 rounded-2xl p-4 text-white font-semibold shadow-lg active:scale-95 transition" style="background: linear-gradient(135deg,#D6A154,#B9802F)">
        {!! \App\Support\Icon::svg('check', 'w-6 h-6') !!}Kesiapan rilis
    </a>
    <a href="{{ route('vouchers') }}" class="flex flex-col items-center gap-2 bg-white border border-cream rounded-2xl p-4 text-espresso font-semibold shadow-sm active:scale-95 transition">
        {!! \App\Support\Icon::svg('tag', 'w-6 h-6') !!}Voucher
    </a>
    <a href="{{ route('audit') }}" class="flex flex-col items-center gap-2 bg-white border border-cream rounded-2xl p-4 text-espresso font-semibold shadow-sm active:scale-95 transition">
        {!! \App\Support\Icon::svg('history', 'w-6 h-6') !!}Riwayat
    </a>
    <a href="{{ route('backup') }}" class="flex flex-col items-center gap-2 bg-white border border-cream rounded-2xl p-4 text-espresso font-semibold shadow-sm active:scale-95 transition">
        {!! \App\Support\Icon::svg('save', 'w-6 h-6') !!}Backup
    </a>
</div>
<p class="text-sm text-espresso mb-4">Data yang masih bertanda <b>[TBD_OWNER]</b> perlu diganti dengan data asli kafe.</p>

<form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
    @csrf @method('PUT')

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <div class="font-medium">Identitas</div>
        <div>
            <label class="block text-sm mb-1">Nama toko *</label>
            <input type="text" name="store_name" value="{{ old('store_name', $v['store_name']) }}" required maxlength="80" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Alamat</label>
            <input type="text" name="store_address" value="{{ old('store_address', $v['store_address']) }}" maxlength="200" class="{{ $input }}">
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-sm mb-1">Telepon</label>
                <input type="text" name="store_phone" value="{{ old('store_phone', $v['store_phone']) }}" maxlength="40" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Jam buka</label>
                <input type="text" name="opening_hours" value="{{ old('opening_hours', $v['opening_hours']) }}" maxlength="120" class="{{ $input }}">
            </div>
        </div>
        <div>
            <label class="block text-sm mb-1">Tentang kafe (tampil di beranda website)</label>
            <textarea name="about_text" rows="4" maxlength="600" class="{{ $input }}">{{ old('about_text', $v['about_text']) }}</textarea>
            <p class="text-xs text-espresso mt-1">Ceritakan kafe Anda dengan kata-kata sendiri. Maksimal 600 huruf.</p>
        </div>
    </div>

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <div class="font-medium">Pajak dan biaya</div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-sm mb-1">Pajak (%)</label>
                <input type="number" name="tax_percent" value="{{ old('tax_percent', $v['tax_percent']) }}" min="0" max="100" step="0.01" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Service charge (%)</label>
                <input type="number" name="service_percent" value="{{ old('service_percent', $v['service_percent']) }}" min="0" max="100" step="0.01" required class="{{ $input }}">
            </div>
        </div>
        <p class="text-xs text-espresso">Rumus: service dihitung dari (subtotal − diskon); pajak dihitung dari (subtotal − diskon + service). Isi 0 jika tidak dipakai.</p>
    </div>

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <div class="font-medium">Struk dan nomor pesanan</div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-sm mb-1">Ukuran kertas</label>
                <select name="paper_width" class="{{ $input }}">
                    <option value="58" @selected(old('paper_width', $v['paper_width']) === '58')>58 mm</option>
                    <option value="80" @selected(old('paper_width', $v['paper_width']) === '80')>80 mm</option>
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">Awalan nomor pesanan</label>
                <input type="text" name="order_number_prefix" value="{{ old('order_number_prefix', $v['order_number_prefix']) }}" maxlength="10" required class="{{ $input }}">
            </div>
        </div>
        <div>
            <label class="block text-sm mb-1">Kalimat penutup struk</label>
            <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $v['receipt_footer']) }}" maxlength="120" class="{{ $input }}">
        </div>
        <p class="text-xs text-espresso">Contoh nomor pesanan: <b>{{ old('order_number_prefix', $v['order_number_prefix']) }}-{{ now()->format('ymd') }}-0001</b></p>
    </div>

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <div class="font-medium">Hari laporan (lewat tengah malam)</div>
        @php
            $bds = old('business_day_start', $v['business_day_start']);
            $bdOpts = collect(range(3, 12))->map(fn ($h) => sprintf('%02d:00', $h))->push($bds)->unique()->sort()->values();
        @endphp
        <div>
            <label class="block text-sm mb-1">Hari baru dimulai pukul</label>
            <select name="business_day_start" class="{{ $input }}">
                @foreach ($bdOpts as $o)
                    <option value="{{ $o }}" @selected($bds === $o)>{{ $o }}</option>
                @endforeach
            </select>
        </div>
        <p class="text-xs text-espresso">Penjualan sebelum jam ini dihitung ke hari sebelumnya. Contoh dengan jam 09:00: buka Senin 10:00, tutup Selasa 02:00 tercatat hari Senin; transaksi Selasa 09:00 ke atas tercatat hari Selasa. Pergantian hari berjalan otomatis, walau shift belum ditutup.</p>
    </div>

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <div class="font-medium">Pembayaran non-tunai (teks yang tampil di kasir)</div>
        <div>
            <label class="block text-sm mb-1">Catatan QRIS</label>
            <input type="text" name="qris_note" value="{{ old('qris_note', $v['qris_note']) }}" maxlength="200" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Catatan transfer (nomor rekening)</label>
            <input type="text" name="transfer_note" value="{{ old('transfer_note', $v['transfer_note']) }}" maxlength="200" class="{{ $input }}">
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm bg-cream rounded-xl p-3">
        <input type="checkbox" name="online_ordering" value="1" @checked($v['online_ordering'] === '1')>
        Terima pesanan online dari website / QR meja
    </label>

    <label class="flex items-center gap-2 text-sm bg-cream rounded-xl p-3">
        <input type="checkbox" name="allow_negative_stock" value="1" @checked($v['allow_negative_stock'] === '1')>
        Izinkan stok bahan minus (penjualan tetap jalan walau stok bahan di sistem kurang)
    </label>

    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan pengaturan</button>
</form>
@endsection
