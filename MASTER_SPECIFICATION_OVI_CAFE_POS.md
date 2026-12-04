# MASTER SPECIFICATION — OVI CAFE POS
**Versi:** 2.0 (Dirancang ulang: fokus bangun cepat, APK dulu, tanpa tahap pengujian)
**Bahasa:** Indonesia
**AI Developer:** Claude (Anthropic)
**Pemilik proyek:** Pemula — semua instruksi harus langkah demi langkah dan bisa disalin.
**Dokumen pasangan:** `MASTER_PROMPT_OVI_CAFE_POS.md`

> Dokumen ini adalah satu dari DUA file master resmi. Bagian **13. STATUS PROGRES** adalah catatan hidup:
> dibaca di awal setiap sesi Claude baru dan diperbarui setiap selesai satu langkah.

---

## 0. Hasil Audit Rancangan Lama (v1.0) dan Perubahan

| # | Masalah di v1.0 | Perbaikan di v2.0 |
|---|---|---|
| 1 | Cakupan v1 terlalu besar (offline sync, reservasi stok, refund parsial, ±60 tabel, 12 halaman web) | Dipecah jadi MVP (APK siap pakai) lalu fase tambahan |
| 2 | Wajib pengujian di banyak bagian | **Tidak ada tahap pengujian.** Fokus bangun dan selesaikan fitur |
| 3 | Flutter + SQLite + sync offline sejak awal (berat, butuh banyak setup) | Laravel jadi satu-satunya basis kode. APK = cangkang Android (Capacitor) yang membuka aplikasi Laravel |
| 4 | "Arena AI" sebagai developer | Diganti **Claude** |
| 5 | Tidak ada mekanisme lanjut jika sesi AI habis | Ada **Protokol Checkpoint** dan **Prompt Pembuka** (lihat file PROMPT) + bagian Status Progres di dokumen ini |
| 6 | AI diminta audit panjang dan minta persetujuan berkali-kali sebelum coding | AI langsung bekerja; hanya bertanya jika benar-benar buntu |
| 7 | Stok: reservasi + reversal rumit | v1 sederhana: stok bahan berkurang saat pesanan **dikonfirmasi**; dikembalikan saat dibatalkan |
| 8 | Data uang `decimal` campur aturan | Uang disimpan sebagai **bilangan bulat Rupiah** (tanpa desimal) |

Keputusan lama yang **diubah atas permintaan Owner** (catatan sesuai aturan kontinuitas):

| Keputusan lama | Keputusan baru | Tanggal | Alasan |
|---|---|---|---|
| APK Flutter + SQLite offline | APK cangkang Capacitor membuka Laravel; offline ditunda ke Fase 5 | 2026-12-04 | Target APK malam ini, pemula, setup lebih ringan, update tampilan tanpa build ulang APK |
| Arena AI | Claude | 2026-12-04 | Alat yang dipakai Owner |
| Wajib pengujian | Tanpa tahap pengujian | 2026-12-04 | Permintaan Owner: fokus bangun fitur |

---

## 1. Tujuan dan Prinsip

OVI CAFE POS adalah sistem kasir dan pengelolaan kafe: APK Android untuk Owner/Karyawan, website pemesanan untuk pelanggan, satu backend Laravel, satu database MySQL.

Prinsip:
- **Satu basis kode (Laravel).** Tampilan POS adalah halaman web responsif ramah layar HP/tablet.
- **APK dulu, fitur menyusul.** APK dibuat cepat; fitur baru langsung muncul di APK karena APK memuat aplikasi dari server.
- Server menghitung harga, total, dan nomor pesanan. Jangan percaya angka dari browser/APK.
- Transaksi final tidak dihapus; koreksi lewat pembatalan.
- Jangan mengarang data bisnis (logo, alamat, harga). Pakai placeholder bertanda `TBD_OWNER`.
- Sederhana dan stabil lebih penting daripada lengkap.
- Tanpa KDS. Dapur/barista memakai daftar pesanan dan KOT cetak.
- **Selalu tanya sebelum mencetak.**

## 2. Teknologi (versi dipilih Claude saat S0/S1 lalu dicatat di Bagian 13)

| Komponen | Pilihan |
|---|---|
| Backend + web | Laravel (versi stabil terbaru yang kompatibel dengan PHP di laptop) |
| Tampilan interaktif | Livewire + Tailwind CSS (via Vite) |
| Database | MySQL (lokal lewat Laragon) |
| Login | Sesi bawaan Laravel (tanpa Sanctum di MVP) |
| APK | Capacitor Android (cangkang yang memuat URL aplikasi) |
| Cetak Bluetooth | Dipilih saat langkah S7 (lihat Bagian 7.5) |
| Editor | VS Code |
| Build APK | Android Studio |
| Versi kode | Git (GitHub opsional) |
| Hosting target | AnymHost — verifikasi paket saat Fase 6 |

Alur:

```text
HP Android (APK Capacitor) ──┐
Browser pelanggan / QR meja ─┼──> Laravel (web + logika bisnis) ──> MySQL
Browser laptop (Owner) ──────┘
```

Tahap lokal malam ini: Laravel berjalan di laptop (`php artisan serve --host=0.0.0.0`), HP dan laptop di Wi-Fi yang sama, APK menunjuk ke IP laptop. Setelah hosting siap: ganti URL di konfigurasi Capacitor lalu build ulang APK sekali.

## 3. Peran dan Permission

Hanya dua peran: **OWNER** dan **EMPLOYEE (Karyawan/Kasir)**. Jangan menambah peran lain.

- Owner: akses penuh.
- Karyawan: akses sesuai daftar permission yang diatur Owner. Permission disimpan di kolom JSON `users.permissions`.

Daftar permission: `dashboard.view`, `pos.use`, `orders.view`, `orders.manage`, `tables.view`, `tables.manage`, `products.view`, `products.manage`, `inventory.view`, `inventory.manage`, `purchases.view`, `purchases.manage`, `reports.sales.view`, `cash_shift.open`, `cash_shift.close`, `printing.manage`.

Owner-only: laporan laba/rugi, keuangan, kelola karyawan dan permission, pengaturan sistem, backup, audit log.

Setiap halaman dan aksi dicek permission-nya di server (middleware/policy), bukan hanya menyembunyikan tombol.

## 4. Roadmap (Fase)

| Fase | Isi | Hasil |
|---|---|---|
| **1 — MVP APK (target malam ini)** | S0–S8 | APK terpasang di HP: login, produk, kasir, pesanan, struk/KOT, meja, laporan harian |
| 2 | S9 | Website pelanggan: menu, keranjang, checkout tamu, tracking, QR meja |
| 3 | S10 | Inventaris, resep, HPP, supplier, pembelian |
| 4 | S11 | Shift kasir, pengeluaran, modal, penarikan, laba rugi |
| 5 | S12–S13 | Promo/voucher, audit log, backup, offline + sinkronisasi |
| 6 | S14 | Deploy AnymHost, APK rilis bertanda tangan |

Daftar langkah rinci dan cara mengerjakannya ada di `MASTER_PROMPT_OVI_CAFE_POS.md` Bagian 6. Centang progres ada di Bagian 13 di bawah.

## 5. Fitur MVP (Fase 1)

1. **Login** Owner/Karyawan, logout, ganti password.
2. **Layout mobile-first**: navigasi bawah/samping, warna brand (Espresso Brown, Cream, Caramel Gold, Warm White, Deep Brown), font Inter.
3. **Kategori dan produk**: nama, kategori, harga, gambar (opsional), aktif/nonaktif. Varian sederhana (mis. ukuran dengan selisih harga) dan modifier/topping dengan harga tambahan.
4. **Kasir (POS)**: pilih produk, varian/modifier, jumlah, catatan; jenis layanan `DINE_IN` / `TAKEAWAY` / `DELIVERY`; pilih meja bila dine-in; nama pelanggan opsional; diskon manual (nominal/persen, permission-nya bisa diatur); pajak/service charge dari pengaturan; bayar Tunai (hitung kembalian) / QRIS manual / Transfer manual (staf menandai lunas).
5. **Daftar pesanan**: filter status/tanggal, ubah status, batalkan dengan alasan, lihat detail.
6. **Cetak**: tombol Cetak → dialog (Struk / KOT / Keduanya / Batal) → cetak. Printer struk dan KOT bisa diatur terpisah.
7. **Meja**: daftar meja, status `AVAILABLE`/`OCCUPIED`/`CLEANING`, tautan pesanan dine-in ke meja.
8. **Dashboard dan laporan penjualan**: penjualan hari ini, jumlah pesanan, per metode bayar, produk terlaris, rentang tanggal.
9. **Pengaturan toko**: nama, alamat, telepon, jam buka, pajak %, service %, format struk, ukuran kertas 58/80 mm (semua placeholder `TBD_OWNER` sampai Owner mengisi).
10. **Kelola karyawan** (Owner): tambah akun, atur permission.

## 6. Aturan Bisnis Inti

### 6.1 Nomor pesanan
- Dibuat server saat pesanan disimpan, format default `OVI-YYMMDD-0001` (urut per hari, bisa diubah di pengaturan). Dibuat di dalam transaksi database agar tidak kembar.
- Setiap pesanan juga punya UUID.

### 6.2 Status
- Pesanan: `PENDING` → `CONFIRMED` → `PREPARING` → `READY` → `COMPLETED`; `CANCELLED` dari status mana pun sebelum `COMPLETED`. Pesanan kasir langsung `CONFIRMED`.
- Pembayaran (terpisah): `UNPAID`, `PAID`, `REFUNDED`.
- Riwayat perubahan status dicatat (siapa, kapan, alasan).

### 6.3 Harga
- Server menghitung ulang: harga produk + varian + modifier, diskon, pajak, service, total. Simpan snapshot nama dan harga di `order_items` agar riwayat tidak berubah ketika produk diubah.
- Uang = bilangan bulat Rupiah.

### 6.4 Pembayaran manual
- QRIS/transfer manual dikonfirmasi staf. Sistem tidak mengklaim verifikasi otomatis.

### 6.5 Stok (mulai Fase 3)
- Stok bahan berkurang saat pesanan `CONFIRMED` sesuai resep; kembali saat `CANCELLED`.
- Stok negatif ditolak kecuali Owner mengizinkan di pengaturan.
- Stok masuk hanya saat barang diterima (bukan saat PO dibuat).

### 6.6 Keuangan (mulai Fase 4)
- Omzet ≠ laba. Laba kotor = penjualan bersih − HPP. Laba bersih = laba kotor − biaya operasional.
- Penarikan Owner bukan biaya. Modal bukan omzet. Jangan hitung pembayaran dua kali.

## 7. Pencetakan

### 7.1 Aturan
Tidak ada auto-print. Setelah tombol Cetak ditekan, tampil dialog: **Cetak struk / Cetak KOT / Cetak keduanya / Batal**. Tidak ada cetak tanpa pilihan pengguna.

### 7.2 Struk pelanggan
Logo dan info kafe, nomor pesanan, tanggal/jam, kasir, jenis layanan dan meja, item (varian/modifier, qty, harga), diskon, pajak/service, total, metode bayar, dibayar, kembalian, ucapan terima kasih.

### 7.3 KOT
Nama kafe, nomor pesanan, jam, jenis layanan, meja, item + qty + varian + modifier + catatan. **Tanpa harga.**

### 7.4 Printer
Dua pengaturan terpisah (struk dan KOT); boleh satu printer yang sama. Target Bluetooth thermal 58 mm dan 80 mm. Kegagalan cetak tidak membuat transaksi ganda; tampilkan pesan jelas dan tombol coba lagi.

### 7.5 Cara cetak dari APK (dipilih saat S7)
Claude memeriksa opsi berikut dan memilih yang paling cepat jalan lalu mencatatnya di Bagian 13:
- **Opsi A:** plugin Capacitor untuk printer thermal Bluetooth (cek kompatibilitas Bluetooth classic/BLE dengan printer milik Owner).
- **Opsi B (cadangan):** aplikasi pihak ketiga RawBT yang menerima perintah ESC/POS dari halaman web.
- Semua kode cetak dibungkus satu layanan (`PrintService`) agar metode bisa diganti tanpa mengubah alur transaksi.
Model/merek printer Owner: `TBD_OWNER`.

## 8. Database

### 8.1 Tabel MVP (Fase 1)
- `users` (id, name, email/username, password, role `OWNER|EMPLOYEE`, permissions JSON, is_active)
- `settings` (key, value)
- `categories` (id, name, sort_order, is_active)
- `products` (id, category_id, name, sku, price, image_path, is_active)
- `product_variants` (id, product_id, name, price_diff)
- `modifier_groups` (id, name, is_required, max_select)
- `modifiers` (id, modifier_group_id, name, price)
- `product_modifier_groups` (product_id, modifier_group_id)
- `dining_tables` (id, label, status, qr_token)
- `orders` (id, uuid, order_number, source `POS_APP|WEBSITE|QR_TABLE`, service_type, table_id, customer_name, customer_phone, status, payment_status, subtotal, discount, tax, service_charge, total, notes, created_by, created_at, …)
- `order_items` (id, order_id, product_id, name_snapshot, variant_snapshot, unit_price, qty, line_total, notes)
- `order_item_modifiers` (id, order_item_id, name_snapshot, price)
- `order_status_histories` (id, order_id, from_status, to_status, reason, user_id, created_at)
- `payments` (id, order_id, method `CASH|QRIS|TRANSFER`, amount, received, change, confirmed_by, created_at)
- `print_jobs` (id, order_id, doc_type `RECEIPT|KOT`, user_id, result, created_at)
- `order_number_sequences` (date, last_number)

### 8.2 Tabel fase berikutnya (dibuat hanya saat fasenya dikerjakan)
- Fase 3: `ingredients`, `units`, `recipes`, `recipe_items`, `stock_movements`, `stock_adjustments`, `waste_records`, `suppliers`, `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items`
- Fase 4: `cash_shifts`, `cash_movements`, `expense_categories`, `expenses`, `capital_entries`, `owner_withdrawals`, `supplier_payments`
- Fase 5: `promotions`, `vouchers`, `audit_logs`, `backup_records`, `sync_queue_log`

Aturan: migration harus bisa jalan dari database kosong; perubahan skema = migration baru (jangan edit migration lama yang sudah dijalankan; jika baru dan belum berisi data penting, boleh `php artisan migrate:fresh --seed`). Zona waktu aplikasi `Asia/Jakarta`.

## 9. Halaman Web Utama

- `/login`
- `/app` dashboard
- `/app/pos` kasir
- `/app/orders`, `/app/orders/{id}`
- `/app/products`, `/app/categories`
- `/app/tables`
- `/app/reports`
- `/app/settings`, `/app/staff` (Owner)
- Fase 2 (publik): `/`, `/menu`, `/menu/{produk}`, `/cart`, `/checkout`, `/track`, `/t/{token-meja}`, `/about`, `/location`, `/contact`, `/privacy`

Pelacakan pesanan publik: kode pesanan + nomor telepon pelanggan, dengan rate limit.

## 10. Membuat APK (Capacitor)

Dikerjakan **lebih awal** (langkah S4) agar APK sudah ada sejak awal dan tinggal "hidup" seiring fitur bertambah.

Ringkasan cara kerja:
1. Di folder proyek Laravel: pasang Capacitor (`@capacitor/core`, `@capacitor/cli`, `@capacitor/android`).
2. `capacitor.config.ts`: `appId` (mis. `com.ovicafe.pos`), `appName` "OVI CAFE POS", `server.url` = alamat aplikasi (lokal: `http://IP-LAPTOP:8000`), `server.cleartext` = true selama masih http lokal.
3. `npx cap add android` lalu `npx cap open android` → Android Studio → Build → Build APK(s).
4. Pasang APK di HP.
5. Setelah ada domain HTTPS: ubah `server.url`, matikan cleartext, build ulang.

Konsekuensi: APK v1 butuh internet/Wi-Fi ke server. Mode offline = Fase 5.
Ikon dan splash: placeholder sampai logo resmi dari Owner (`TBD_OWNER`).

## 11. Keamanan (versi ringan tapi wajib)

Password di-hash Laravel; validasi input di server; cek permission di server; CSRF aktif; rate limit login/checkout/tracking; `.env` tidak masuk Git; HTTPS saat produksi; data pelanggan ditampilkan seperlunya.

## 12. Data yang Masih Ditanyakan ke Owner (TBD_OWNER)

Semua diisi data dummy bertanda jelas lewat seeder, mudah diganti lewat halaman Pengaturan/Produk:
- Logo, nama resmi, alamat, telepon, jam buka
- Daftar menu, kategori, harga, varian, modifier
- Daftar bahan, satuan, resep, harga beli
- Jumlah dan label meja
- Merek/model printer, ukuran kertas, jenis koneksi
- Metode pembayaran yang diterima (QRIS/transfer: nomor rekening/gambar QRIS)
- Pajak, service charge, aturan diskon/refund
- Area dan ongkos delivery
- Domain dan paket AnymHost
- Perangkat Android yang dipakai

Saat Owner menjawab: catat jawabannya di Bagian 13 (tabel "Data Owner yang sudah diterima") dan perbarui data lewat seeder atau halaman admin.

## 13. STATUS PROGRES (catatan hidup — WAJIB diperbarui)

**Terakhir diperbarui:** 2026-12-04 (S1–S3 selesai; S4 file dibuat — menunggu Owner membangun APK)
**Environment laptop:** Windows + Laragon. PHP 8.5.8, Composer 2.10.3, Node v22.23.1, npm 10.9.8, Git 2.37.3, MySQL 8.0.30. Android Studio: sedang dipasang/menunggu konfirmasi Owner.
**Versi yang dipakai:** Laravel (versi dari `composer create-project`, cek `composer.json`), Livewire (composer require livewire/livewire), Tailwind via Vite bawaan Laravel
**Folder proyek:** `C:\laragon\www\ovi-cafe-pos` (dua file master ada di root proyek)
**Database:** MySQL `ovi_cafe_pos`, user `root`, tanpa password (lokal)
**Branch/commit terakhir:** master, commit "S1: proyek Laravel awal"
**Mode kerja Claude:** B (chat claude.ai, Claude mengirim file dalam ZIP untuk diekstrak ke folder proyek)

### Daftar langkah (centang `[x]` jika benar-benar selesai)
- [~] S0 Siapkan laptop (alat sudah ada; Android Studio dan USB debugging HP: Owner bilang sudah)
- [x] S1 Proyek Laravel + database + Livewire + Git
- [x] S2 Migration dan seeder dummy (migrate:fresh --seed dijalankan Owner)
- [x] S3 Login, role/permission, layout mobile-first (Owner sudah dipandu login)
- [~] S4 **APK cangkang (Capacitor) terpasang di HP** ← target malam ini (file `capacitor.config.json` + `capacitor-www/index.html` dalam `S4_files.zip`; Owner tinggal mengisi IP dan build di Android Studio)
- [ ] S5 Kategori dan produk (varian, modifier)
- [ ] S6 Kasir (POS) + nomor pesanan + pembayaran
- [ ] S7 Daftar pesanan + status + pembatalan + struk/KOT + dialog cetak
- [ ] S8 Meja, pengaturan toko, dashboard/laporan sederhana, kelola karyawan
- [ ] S9 Website pelanggan + QR meja
- [ ] S10 Inventaris, resep, HPP, supplier, pembelian
- [ ] S11 Keuangan: shift, pengeluaran, modal, penarikan, laba rugi
- [ ] S12 Promo/voucher + audit log + backup
- [ ] S13 Offline + sinkronisasi
- [ ] S14 Deploy AnymHost + APK rilis

### Fitur selesai
- Proyek Laravel dasar berjalan di `http://127.0.0.1:8000`.
- Database MVP + data dummy terisi (S2).

### Sedang dikerjakan
- S4: Capacitor Android. `capacitor.config.json` (appId com.ovicafe.pos, webDir `capacitor-www`, `server.url` = `http://IP-LAPTOP:8000`, cleartext true). Placeholder IP `GANTI_IP_LAPTOP` harus diganti Owner. Jika IP laptop berubah: ubah `server.url`, jalankan `npx cap sync android`, build ulang.

### File dibuat/diubah (S2)
- `database/migrations/2026_12_04_000001_add_ovi_columns_to_users_table.php` (tambah role, permissions JSON, phone, is_active ke users)
- `database/migrations/2026_12_04_000002_create_catalog_tables.php` (settings, categories, products, product_variants, modifier_groups, modifiers, product_modifier_groups, dining_tables)
- `database/migrations/2026_12_04_000003_create_order_tables.php` (order_number_sequences, orders, order_items, order_item_modifiers, order_status_histories, payments, print_jobs)
- `app/Models/*.php` (User [diganti; method `can_do()` dan `isOwner()`], Setting [get/put], Category, Product, ProductVariant, ModifierGroup, Modifier, DiningTable, Order, OrderItem, OrderItemModifier, OrderStatusHistory, Payment, PrintJob)
- `database/seeders/*.php` (DatabaseSeeder, UserSeeder, SettingSeeder, DummyCatalogSeeder, TableSeeder)

### File dibuat/diubah (S3)
- `routes/web.php` (diganti: `/login`, `/logout`, grup `/app` dengan middleware `auth`; halaman sementara untuk pos, orders, products, tables, reports, settings, staff dalam array `$pages`; **langkah berikutnya mengganti satu per satu menjadi route asli**)
- `app/Http/Controllers/AuthController.php` (showLogin, login [cek is_active, throttle 10/menit], logout)
- `app/Http/Middleware/EnsurePermission.php` (pakai: `EnsurePermission::class . ':pos.use'`), `EnsureOwner.php` — dipanggil dengan nama kelas, tanpa edit `bootstrap/app.php`
- `resources/views/layouts/app.blade.php` (header cokelat, nama toko dari settings, navigasi bawah sesuai permission, Tailwind via CDN, `@livewireStyles/@livewireScripts`)
- `resources/views/auth/login.blade.php`, `dashboard.blade.php`, `placeholder.blade.php`

### File dibuat/diubah (S4)
- `capacitor.config.json`, `capacitor-www/index.html` (halaman cadangan jika server tidak terjangkau), folder `android/` (dibuat `npx cap add android`), `package.json` (tambah paket @capacitor/*)

### Database / migration
- Uang = bilangan bulat Rupiah (`unsignedBigInteger`). Selisih harga varian boleh negatif (`bigInteger`).
- Akun awal (WAJIB diganti nanti): `owner@ovicafe.local` / `Owner123!` (OWNER); `kasir@ovicafe.local` / `Kasir123!` (EMPLOYEE).
- Data dummy bertanda `[DUMMY]` dan `[TBD_OWNER]`: 3 kategori, 8 produk, varian Regular/Large, grup topping, 8 meja, settings default.

### Perintah penting yang sudah dijalankan
- S1: `composer create-project laravel/laravel`, `composer require livewire/livewire`, `npm install`, `npm run build`, `php artisan migrate`, `git init`, commit pertama.

### Error dan penyelesaian
- `rmdir ovi-temp` gagal karena `robocopy /MOVE` sudah menghapus folder sementara; tidak berdampak.

### Data Owner yang sudah diterima
(belum ada — semua masih `TBD_OWNER`)

### Keputusan baru (selain Bagian 0)
- Tabel `users` memakai login email (bawaan Laravel), bukan username.
- Permission dicek lewat `User::can_do('nama.permission')`.
- Nomor pesanan: tabel `order_number_sequences` (per tanggal), dibuat server di dalam transaksi pada S6.
- Tailwind lewat CDN (`cdn.tailwindcss.com`) agar tidak perlu `npm run build` tiap perubahan; warna brand didefinisikan di `tailwind.config` di layout (espresso, deep, cream, caramel, warm). Ganti ke Vite saat deploy (S14).
- Setiap halaman baru: `@extends('layouts.app')` dan route dengan middleware `EnsurePermission` atau `EnsureOwner`.

### Risiko / blocker
- Printer Bluetooth: kompatibilitas plugin belum diketahui (menunggu merek/model printer Owner).
- PHP 8.5 sangat baru; jika ada paket yang menolak, sesuaikan versi paket.

### NEXT EXACT STEP
**Jika APK terpasang dan halaman login tampil di HP:** tandai S4 `[x]`, lanjut **S5**: ganti route placeholder `products` (dan `categories`) di `routes/web.php` dengan route asli; buat `app/Livewire/Products/ProductManager.php` + view (daftar produk, cari, tambah/ubah/nonaktifkan, pilih kategori, harga, upload gambar ke `storage/app/public/products`, kelola varian, pilih grup modifier), halaman kategori, dan `php artisan storage:link`. Permission `products.view` (lihat) dan `products.manage` (ubah). **Jika APK gagal:** cek IP di `capacitor.config.json`, server `php artisan serve --host=0.0.0.0 --port=8000` menyala, firewall port 8000, HP satu Wi-Fi.

---
**Akhir MASTER SPECIFICATION OVI CAFE POS v2.0**
