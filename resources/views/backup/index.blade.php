@extends('layouts.app')
@section('title', 'Backup — OVI CAFE POS')

@section('content')
<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Backup data</h2>
    <a href="{{ route('settings') }}" class="text-sm text-espresso underline">← Pengaturan</a>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 space-y-3">
    <p class="text-sm">Backup adalah salinan <b>seluruh data</b> (pesanan, produk, stok, keuangan, karyawan, dll.) dalam satu file <code>.sql</code>.</p>

    <form method="POST" action="{{ route('backup.download') }}">
        @csrf
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">💾 Unduh backup sekarang</button>
    </form>

    <div class="bg-yellow-100 text-yellow-900 text-xs rounded-lg p-3 space-y-1">
        <div><b>Lakukan dari browser di komputer</b> (bukan dari aplikasi HP) — unduhan dari dalam aplikasi HP mungkin tidak tersimpan.</div>
        <div>Simpan file di tempat <b>lain</b> selain komputer ini (flashdisk atau Google Drive). Backup yang hanya ada di satu komputer ikut hilang bila komputer rusak.</div>
        <div>Disarankan backup <b>setiap hari</b> setelah tutup, dan <b>wajib</b> sebelum memperbarui aplikasi.</div>
    </div>
</div>

<div class="bg-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-medium">Cara memulihkan (jika perlu)</div>
    <ol class="list-decimal pl-5 text-xs text-espresso space-y-1">
        <li>Buka <b>HeidiSQL</b> dari Laragon, masuk ke database <code>ovi_cafe_pos</code>.</li>
        <li>Menu <b>File → Run SQL file…</b>, pilih file backup, lalu jalankan.</li>
        <li>Data akan kembali seperti saat backup dibuat. <b>Data setelah backup itu hilang</b>, jadi lakukan hanya jika benar-benar perlu.</li>
    </ol>
</div>

<div class="bg-white border border-cream rounded-xl p-3">
    <div class="font-medium text-sm mb-2">Riwayat backup</div>
    @forelse ($records as $r)
        <div class="flex justify-between gap-3 py-1.5 border-b border-cream last:border-0 text-sm">
            <div class="min-w-0">
                <div class="truncate font-mono text-xs">{{ $r->file_name }}</div>
                <div class="text-xs text-espresso">{{ $r->created_at->format('d/m/Y H:i') }}@if ($r->user) · {{ $r->user->name }} @endif</div>
            </div>
            <div class="text-xs text-espresso shrink-0">{{ number_format($r->size_bytes / 1024, 0, ',', '.') }} KB</div>
        </div>
    @empty
        <div class="text-xs text-espresso">Belum pernah backup.</div>
    @endforelse
</div>
@endsection
