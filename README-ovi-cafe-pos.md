# OVI Cafe POS

Sistem **Point of Sale (POS) dan pemesanan online** untuk kafe: kasir, pesanan dari meja (QR) dan website, stok bahan, keuangan, hingga aplikasi Android.

> **Status: In Development.** Aplikasi web dan APK Android sudah berjalan. Uji cetak struk thermal Bluetooth pada printer fisik dan pemasangan di hosting produksi masih dalam proses.

## Tujuan

Menggantikan pencatatan manual kafe dengan satu sistem: kasir cepat, pesanan pelanggan masuk langsung ke staf, stok bahan terpotong otomatis lewat resep, dan laporan keuangan tersedia tanpa rekap manual.

## Fitur utama

| Area | Isi |
|---|---|
| **Kasir (POS)** | Pesanan cepat, varian dan topping, voucher, gabung/pisah pesanan, tambah item ke pesanan berjalan |
| **Pesanan** | Alur status pesanan, pembayaran, pembatalan, ubah pesanan, riwayat status |
| **Pesanan pelanggan** | Website menu publik, QR per meja, pelacakan pesanan, pembayaran di kasir/QRIS/transfer |
| **Produk dan menu** | Kategori, produk, varian, grup topping, penanda stok habis |
| **Stok bahan** | Bahan, resep per produk, mutasi dan penyesuaian stok, pemasok, pembelian dan pembayarannya |
| **Keuangan** | Pengeluaran, modal dan penarikan owner, laba, shift kas dan pergerakan kas |
| **Laporan** | Penjualan, per metode bayar dan per hari; ekspor Excel (.xlsx) dan PDF |
| **Struk** | Cetak struk dan label (ESC/POS) lewat printer thermal Bluetooth dari aplikasi Android |
| **Keamanan dan admin** | Hak akses per izin (Owner dan Karyawan), paksa ganti password, security headers, audit log, backup |
| **Aplikasi Android** | Cangkang Flutter (WebView) dengan cetak Bluetooth dan pemeriksa koneksi server |

## Teknologi

- **Backend:** Laravel 13, PHP 8.3+, Eloquent (30 model, 15 migrasi)
- **Frontend:** Blade, Tailwind CSS 4, JavaScript
- **Mobile:** Flutter (`webview_flutter`, `print_bluetooth_thermal`)
- **Database:** MySQL (atau SQLite untuk uji lokal)
- **Alat:** Laragon, Vite, Git/GitHub, pengembangan berbantuan AI (Claude) dengan dokumen spesifikasi di `serah-terima/`

## Menjalankan secara lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
# atur DB_* di .env (MySQL) lalu:
php artisan migrate --seed
npm install
node scripts/buat-css.cjs     # membangun CSS Tailwind
npm run build
php artisan serve
```

Panduan pemasangan di hosting: [`PANDUAN_DEPLOY_HOSTING.md`](PANDUAN_DEPLOY_HOSTING.md).
Aplikasi Android: lihat `mobile_src/` dan `scripts/buat-apk.cjs`.

## Struktur singkat

```
app/Http, app/Services   controller, middleware (EnsurePermission, EnsureOwner), layanan (OrderService, StockService, VoucherService, ...)
app/Models               30 model domain
database/                migrasi dan seeder
resources/views/         pos, orders, inventory, finance, reports, public, ...
mobile_src/              kode sumber aplikasi Android (Flutter)
serah-terima/            spesifikasi, checkpoint, dan catatan keamanan
```

## Catatan jujur

- Cetak thermal Bluetooth belum diuji pada printer fisik.
- Jumlah tes otomatis masih minim (tes bawaan Laravel); ini bagian yang akan ditambah.
- Belum ada demo publik; data contoh hanya lewat seeder.

## Pengembang

Muhamad Rahel Alvizahri · [GitHub](https://github.com/elrafdinata) · [Portofolio](https://elrafdinata.github.io)
