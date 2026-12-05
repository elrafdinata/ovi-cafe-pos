@extends('layouts.public')
@section('title', 'Kebijakan Privasi — ' . \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
<h1 class="text-2xl font-bold mb-3">Kebijakan privasi</h1>
<div class="bg-white border border-cream rounded-xl p-4 text-sm text-espresso space-y-3">
    <p>Saat memesan lewat website ini, kami meminta <b>nama</b> dan <b>nomor HP</b> Anda (serta alamat bila memilih diantar).</p>
    <p>Data tersebut hanya dipakai untuk memproses dan menghubungi Anda terkait pesanan, serta agar Anda dapat melacak pesanan. Kami tidak menjual data Anda.</p>
    <p>Pesanan disimpan sebagai catatan penjualan kafe. Jika Anda ingin data Anda dihapus, hubungi kami lewat kontak di bagian bawah halaman.</p>
    <p class="text-xs">Catatan untuk pemilik: sesuaikan teks ini dengan kebijakan resmi kafe sebelum diumumkan ke publik.</p>
</div>
@endsection
