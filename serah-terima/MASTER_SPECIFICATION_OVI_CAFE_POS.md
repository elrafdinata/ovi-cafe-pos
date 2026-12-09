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
| 3 | Flutter + SQLite + sync offline sejak awal (berat, butuh banyak setup) | Laravel jadi satu-satunya basis kode. APK = cangkang Android (Flutter WebView) yang membuka aplikasi Laravel |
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
| APK cangkang Capacitor + Android Studio | **APK cangkang Flutter (WebView), dibangun di cloud GitHub Actions; tanpa Android Studio di laptop; dipasang dari HP** | 2026-12-04 | Permintaan Owner: tanpa Android Studio, pakai Flutter, pakai HP. Flutter tetap butuh Android SDK, jadi build dilakukan di GitHub |
| APK cangkang Flutter dibangun di GitHub Actions | **APK cangkang Flutter (WebView) dibangun LOKAL di laptop dengan Flutter + Android SDK lewat terminal (Android Studio tidak dibuka), memakai `node scripts/buat-apk.cjs`; GitHub Actions hanya cadangan opsional** | 2026-12-04 | Owner sudah pernah membangun APK (proyek Karaksa Waste) dengan cara itu |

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
| Tampilan interaktif | Blade + Alpine.js (CDN) + Tailwind CSS (CDN). Livewire terpasang tetapi TIDAK dipakai |
| Database | MySQL (lokal lewat Laragon) |
| Login | Sesi bawaan Laravel (tanpa Sanctum di MVP) |
| APK | Flutter (cangkang WebView, kode di `mobile_src/`) yang memuat URL aplikasi Laravel; alamat server diisi di HP |
| Cetak Bluetooth | Dipilih saat langkah S7 (lihat Bagian 7.5) |
| Editor | VS Code |
| Build APK | Flutter + Android SDK lokal lewat terminal: `node scripts/buat-apk.cjs` (hasil `ovi-cafe-pos.apk` di folder proyek) |
| Versi kode | Git (GitHub opsional) |
| Hosting target | AnymHost — verifikasi paket saat Fase 6 |

Alur:

```text
HP Android (APK Flutter WebView) ──┐
Browser pelanggan / QR meja ─┼──> Laravel (web + logika bisnis) ──> MySQL
Browser laptop (Owner) ──────┘
```

Tahap lokal malam ini: Laravel berjalan di laptop (`php artisan serve --host=0.0.0.0`), HP dan laptop di Wi-Fi yang sama, alamat server di aplikasi diisi IP laptop. Setelah hosting siap: ubah alamat server di aplikasi menjadi domain (tanpa build ulang).

## 3. Peran dan Permission

Hanya dua peran: **OWNER** dan **EMPLOYEE (Karyawan/Kasir)**. Jangan menambah peran lain.

- Owner: akses penuh.
- Karyawan: akses sesuai daftar permission yang diatur Owner. Permission disimpan di kolom JSON `users.permissions`.

Daftar permission: `dashboard.view`, `pos.use`, `pos.discount` (memberi diskon di kasir), `orders.view`, `orders.manage`, `tables.view`, `tables.manage`, `products.view`, `products.manage`, `inventory.view`, `inventory.manage`, `purchases.view`, `purchases.manage`, `reports.sales.view`, `cash_shift.open`, `cash_shift.close`, `printing.manage`.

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
- **Opsi A:** paket Flutter printer thermal Bluetooth + jembatan JavaScript antara WebView dan Flutter (ditambahkan di `mobile_src/`) (cek kompatibilitas Bluetooth classic/BLE dengan printer milik Owner).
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

## 10. Membuat APK (Flutter WebView, build lokal lewat terminal)

Android Studio tidak dibuka. Flutter dan Android SDK yang sudah terpasang di laptop dipakai lewat terminal. Kode cangkang ada di `mobile_src/` (`pubspec.yaml`, `lib/main.dart`). Skrip `scripts/buat-apk.cjs` mengerjakan semuanya: `flutter create` proyek sementara `build_app/`, menyalin kode `mobile_src`, menambahkan izin INTERNET + `usesCleartextTraffic` (http lokal) + nama aplikasi di `AndroidManifest.xml`, `flutter pub get`, `flutter build apk --release`, lalu menyalin hasilnya ke `ovi-cafe-pos.apk` di folder proyek. `build_app/` dan APK masuk `.gitignore`.

Cara kerja:
1. Prasyarat: `flutter doctor -v` menunjukkan Flutter dan Android toolchain tersedia (lisensi: `flutter doctor --android-licenses`). Jika SDK tidak terdeteksi: `flutter config --android-sdk <folder SDK>`.
2. Jalankan `node scripts/buat-apk.cjs` (build pertama ± 5–15 menit, berikutnya lebih cepat).
3. Pasang ke HP: (A) kabel USB + USB debugging, lalu `cd build_app && flutter install --release`; atau (B) salin `ovi-cafe-pos.apk` ke HP (kabel/Google Drive) dan ketuk untuk memasang.
4. Saat pertama dibuka, aplikasi meminta **alamat server** (mis. `http://192.168.1.5:8000`), tersimpan di HP. Jika gagal terhubung muncul layar "Coba lagi" dan "Ubah alamat server".
5. Setelah hosting HTTPS siap: ubah alamat server di aplikasi menjadi domain; tidak perlu build ulang.

Opsional/cadangan: `.github/workflows/build-apk.yml` membangun APK yang sama di GitHub Actions bila repo di-push ke GitHub.

Catatan: skrip menonaktifkan task lint vital (crash di JDK 17) dan, bila build release gagal, otomatis membuat APK debug.

Konsekuensi: build ulang APK hanya perlu saat cangkang berubah (mis. fitur cetak Bluetooth di S7). Fitur Laravel baru langsung muncul di APK. Versi 1 butuh Wi-Fi/internet ke server; offline = Fase 5. Ikon bawaan Flutter sampai logo resmi dari Owner (`TBD_OWNER`).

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

**Terakhir diperbarui:** 2026-12-07 (S12b dianggap selesai; S12c = desain ulang UI/UX modern + responsif dibuat — tanpa migration, tanpa build APK baru. Owner menyatakan hosting sudah ada (PHP/SSH/phpMyAdmin/SSL/document root tersedia) tetapi NILAI pastinya (nama domain, angka versi PHP) belum dikirim. Cetak Bluetooth S7b masih menunggu uji printer asli)
**Environment laptop:** Windows + Laragon. PHP 8.5.8, Composer 2.10.3, Node v22.23.1, npm 10.9.8, Git 2.37.3, MySQL 8.0.30. Android Studio tidak dibuka; Flutter + Android SDK dipakai lewat terminal (sudah pernah dipakai Owner untuk proyek Karaksa Waste). Terverifikasi `flutter doctor -v`: Flutter 3.50.1 (Dart 3.14.0) di `C:\src\flutter`, Android SDK 36.1.0 di `C:\Users\Pongo\AppData\Local\Android\sdk`, JDK Temurin 17.0.18, semua lisensi Android diterima. Visual Studio tidak terpasang (tidak diperlukan).
**Versi yang dipakai:** Laravel (versi dari `composer create-project`, cek `composer.json`), Livewire (composer require livewire/livewire), Tailwind via Vite bawaan Laravel
**Folder proyek:** `C:\laragon\www\ovi-cafe-pos` (dua file master ada di root proyek)
**Database:** MySQL `ovi_cafe_pos`, user `root`, tanpa password (lokal)
**Branch/commit terakhir:** master, commit "S1: proyek Laravel awal"
**Mode kerja Claude:** B (chat claude.ai, Claude mengirim file dalam ZIP untuk diekstrak ke folder proyek)

### Daftar langkah (centang `[x]` jika benar-benar selesai)
- [x] S0 Siapkan laptop (Laragon, PHP, Composer, Node, Git, MySQL ada; Flutter + Android SDK sudah ada dari proyek lain Owner, diperiksa di S4)
- [x] S1 Proyek Laravel + database + Livewire + Git
- [x] S2 Migration dan seeder dummy (migrate:fresh --seed dijalankan Owner)
- [x] S3 Login, role/permission, layout mobile-first (Owner sudah dipandu login)
- [x] S4 APK cangkang Flutter WebView terpasang di HP (build release 46 MB sukses; dipasang ke perangkat 2311DRK48G)
- [x] S5 Kategori dan produk (varian, modifier) (Owner sudah dipandu mencoba)
- [x] S6 Kasir (POS) + nomor pesanan + pembayaran (Owner sudah dipandu mencoba)
- [x] S7 Daftar pesanan + status + pembatalan + lunas + struk/KOT (HTML) + dialog cetak + `print_jobs` (Owner sudah dipandu mencoba)
- [~] S7b Cetak ke printer Bluetooth lewat cangkang Flutter (file dalam `S7b_files.zip`; Owner perlu menjalankan `node scripts/buat-apk.cjs` lagi, memasang APK baru, memasangkan printer, memilih printer, tes cetak). Merek/model printer Owner: belum diketahui
- [x] S8 Meja, pengaturan toko, dashboard/laporan sederhana, kelola karyawan, ganti password (Owner melanjutkan ke S9)
- [x] S9 Website pelanggan + QR meja (Owner melanjutkan ke S10)
- [x] S10 Inventaris, resep, HPP, supplier, pembelian (Owner melanjutkan ke S11)
- [x] S11 Keuangan: shift kasir, pengeluaran, modal, penarikan Owner, laba rugi (Owner melanjutkan ke S12)
- [x] S12 Voucher, audit log, backup (Owner melanjutkan)
- [x] S12b Persiapan rilis (Owner melanjutkan)
- [~] S12c Desain ulang UI/UX modern + responsif (file dalam `S14_files.zip`; tanpa migration)
- [ ] S13 Offline + sinkronisasi
- [ ] S14 Deploy AnymHost + APK rilis

### Fitur selesai
- Proyek Laravel dasar berjalan di `http://127.0.0.1:8000`.
- Database MVP + data dummy terisi (S2).
- Login + hak akses + layout (S3).
- Kategori, produk, varian, topping, gambar (S5).
- Persiapan rilis: Kesiapan rilis, pembersih data uji, reset password, panduan deploy (S12b).
- Voucher, riwayat perubahan (audit log), backup database (S12).
- Shift kasir, pengeluaran, modal, penarikan Owner, laba rugi (S11).
- Stok bahan, resep + HPP, supplier, pembelian + utang (S10).
- Website pelanggan, pemesanan tamu, lacak pesanan, QR meja (S9).
- Meja, Pengaturan, Laporan, Karyawan, Akun (S8) → Fase 1 / MVP lengkap.
- Daftar pesanan, ubah status, lunas, batal, struk/KOT HTML + dialog cetak (S7).
- Build APK dengan cetak Bluetooth: build sempat gagal karena compileSdk 37 (sudah diperbaiki di `scripts/buat-apk.cjs`).
- Kasir POS: keranjang, varian/topping, diskon, bayar Tunai/QRIS/Transfer atau bayar nanti, nomor pesanan harian (S6).
- APK Flutter WebView terpasang di HP. Alamat server di HP: `http://10.95.193.218:8000` (IP `192.168.56.1` = adaptor VirtualBox, JANGAN dipakai; jika Wi-Fi/IP berubah, ubah lewat tombol "Ubah alamat server" di aplikasi).

### Sedang dikerjakan
- S12c: desain ulang UI — kerangka baru (sidebar tablet/laptop, bar bawah + menu Lainnya di HP, bar atas, toast), ikon SVG konsisten, dashboard baru + grafik 7 hari, login baru, kasir dua panel di layar lebar, website pelanggan dipoles, lapisan CSS global.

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
- `mobile_src/pubspec.yaml`, `mobile_src/lib/main.dart`, `scripts/buat-apk.cjs` (harus `.cjs`); `.github/workflows/build-apk.yml` (opsional/cadangan); `build_app/` dan `ovi-cafe-pos.apk` dibuat skrip dan di-.gitignore

### File dibuat/diubah (S5)
- `routes/web.php` (diganti: tambah rute produk/kategori/modifier; placeholder `products` dihapus; rute gambar publik `media.product`)
- `app/Http/Controllers/ProductController.php`, `CategoryController.php`, `ModifierController.php`
- `app/Support/Msg.php` (pesan validasi bahasa Indonesia)
- `app/Models/Product.php` (diganti: accessor `image_url`)
- `resources/views/products/index.blade.php`, `products/form.blade.php`, `categories/index.blade.php`, `modifiers/index.blade.php`
- `resources/views/layouts/app.blade.php` (diganti: pesan sukses/error/validasi + menu aktif juga untuk sub-halaman)

### File dibuat/diubah (S6)
- `routes/web.php` (diganti: `GET /app/pos` nama `pos`, `POST /app/pos/orders` nama `pos.orders.store`; placeholder `pos` dihapus)
- `app/Http/Controllers/PosController.php` (index menyiapkan data produk/meja/pengaturan; store memvalidasi lalu memanggil OrderService)
- `app/Services/OrderService.php` (`createFromPos`: hitung ulang harga di server, validasi varian/topping, diskon butuh `pos.discount`, nomor pesanan terkunci `lockForUpdate`, simpan orders/order_items/order_item_modifiers/order_status_histories/payments, meja jadi OCCUPIED)
- `app/Services/PriceCalculator.php` (rumus total), `app/Exceptions/OrderException.php`
- `app/Support/Msg.php` (diganti: tambah pesan `in`, `min.array`, `max.array`)
- `resources/views/pos/index.blade.php` (kasir Alpine.js: kategori, cari, jendela varian/topping, keranjang, jenis layanan, meja, diskon, bayar Tunai/QRIS/Transfer atau simpan dulu bayar nanti)
- `resources/views/layouts/app.blade.php` (diganti: meta csrf-token, Alpine.js CDN, `x-cloak`; `@livewireStyles/@livewireScripts` dihapus)

### File dibuat/diubah (S7)
- `routes/web.php` (diganti: rute `orders`, `orders.show`, `orders.print`, `orders.print.log` [izin `orders.view`]; `orders.status`, `orders.cancel`, `orders.pay` [izin `orders.manage`]; placeholder `orders` dihapus)
- `app/Http/Controllers/OrderController.php`
- `app/Services/OrderWorkflow.php` (alur status, batal, lunas, pembebasan meja)
- `app/Support/Label.php` (teks Indonesia dan warna label status/pembayaran/layanan)
- `resources/views/orders/index.blade.php`, `show.blade.php`, `print.blade.php`
- `resources/views/pos/index.blade.php` (diganti: tombol "🖨 Cetak struk / KOT" di jendela sukses → `/app/orders/{id}?print=1` yang langsung membuka dialog cetak)

### File dibuat/diubah (S7b)
- `app/Services/EscPos.php` (struk, KOT, tes cetak; 58 mm = 32 kolom, 80 mm = 48 kolom; teks diubah ke ASCII; tanpa perintah potong kertas)
- `app/Http/Controllers/OrderController.php` (diganti: tambah `escpos`, `printLog` menerima `result` REQUESTED/PRINTED/FAILED)
- `app/Http/Controllers/PrinterController.php` (halaman atur printer, data tes cetak, ukuran kertas Owner)
- `routes/web.php` (diganti: `orders.escpos`, `printers`, `printers.test`, `printers.paper`)
- `resources/views/layouts/app.blade.php` (diganti: objek `window.OviPrint` = jembatan ke aplikasi HP)
- `resources/views/orders/show.blade.php` (diganti: dialog cetak memakai jembatan bila ada, jika tidak halaman cetak browser), `orders/index.blade.php` (tombol "Atur printer"), `printers/index.blade.php`
- `mobile_src/pubspec.yaml` (versi 1.1.0+2; tambah `print_bluetooth_thermal`, `permission_handler`), `mobile_src/lib/main.dart` (saluran JavaScript `OviPrinter`), `mobile_src/lib/printer_bridge.dart` (aksi: status, list, select, print)
- `scripts/buat-apk.cjs` (diganti: tambah izin BLUETOOTH/BLUETOOTH_ADMIN [maks SDK 30]/BLUETOOTH_CONNECT di AndroidManifest)

### File dibuat/diubah (S8)
- `routes/web.php` (diganti: rute `tables*`, `reports`, `settings*`, `staff*`, `account*`; blok placeholder dihapus; dashboard memakai `SalesReport`; `weakPassword` memeriksa password bawaan)
- `app/Http/Controllers/TableController.php`, `ReportController.php`, `SettingsController.php`, `StaffController.php`, `AccountController.php`
- `app/Services/SalesReport.php` (ringkasan penjualan: lunas, belum bayar, batal, per metode, per layanan, per hari, 10 produk terlaris)
- `app/Support/Permissions.php` (daftar izin yang bisa diberikan: dashboard.view, pos.use, pos.discount, orders.view, orders.manage, tables.view, tables.manage, products.view, products.manage, reports.sales.view; default kasir baru: dashboard.view, pos.use, orders.view, orders.manage, tables.view, products.view)
- `resources/views/tables/index.blade.php`, `reports/index.blade.php`, `settings/index.blade.php`, `staff/index.blade.php`, `staff/form.blade.php`, `account/edit.blade.php`
- `resources/views/layouts/app.blade.php` (diganti: tombol "Akun" di header), `dashboard.blade.php` (diganti: peringatan password bawaan, kartu "belum dibayar")

### File dibuat/diubah (S9)
- `routes/web.php` (diganti: rute publik `home`, `menu`, `table.landing` `/t/{token}`, `web.order` POST `/order` [throttle 10/menit], `track` GET/POST [throttle 30/menit], `privacy`; `tables.qr`; dashboard menambah `pendingCount`)
- `app/Http/Controllers/PublicController.php` (home [WebView Android langsung diarahkan ke `/app`], tableLanding [simpan token meja di sesi], menu, order, track, privacy)
- `app/Services/OrderService.php` (diganti: tambah `createFromWeb` dan `saveItems`; `createFromPos` memakai `saveItems`)
- `app/Services/OrderWorkflow.php` (diganti: saat PENDING→CONFIRMED dan ada meja, meja jadi OCCUPIED)
- `app/Support/MenuData.php`, `app/Support/Store.php`
- `app/Http/Controllers/TableController.php` (diganti: tambah `qr`), `SettingsController.php` (diganti: `online_ordering`)
- `resources/views/layouts/public.blade.php`, `public/home.blade.php`, `public/menu.blade.php`, `public/track.blade.php`, `public/privacy.blade.php`, `tables/qr.blade.php`
- `resources/views/settings/index.blade.php` (diganti: saklar "Terima pesanan online"), `tables/index.blade.php` (tombol "Cetak QR meja"), `orders/index.blade.php` (muat ulang otomatis 30 detik di tab Aktif), `dashboard.blade.php` (banner pesanan online menunggu)

### File dibuat/diubah (S10)
- `database/migrations/2026_12_05_000001_create_inventory_tables.php` (JALANKAN `php artisan migrate --force`, BUKAN migrate:fresh): `suppliers`, `ingredients`, `recipe_items`, `stock_movements`, `purchase_orders`, `purchase_order_items`, `purchase_payments`
- `app/Models/`: `Supplier`, `Ingredient`, `RecipeItem`, `StockMovement`, `PurchaseOrder`, `PurchaseOrderItem`, `PurchasePayment`; `Product.php` (diganti: relasi `recipeItems`)
- `app/Services/StockService.php` (`move`, `consumeForOrder`, `returnForOrder`, `receivePurchase`, `adjust`), `OrderService.php` (diganti: memanggil `consumeForOrder` di `createFromPos`), `OrderWorkflow.php` (diganti: `consumeForOrder` saat → CONFIRMED, `returnForOrder` saat batal)
- `app/Http/Controllers/InventoryController.php`, `RecipeController.php`, `SupplierController.php`, `PurchaseController.php`
- `app/Support/Fmt.php` (format angka/label), `Permissions.php` (diganti: tambah inventory.view/manage, purchases.view/manage)
- `routes/web.php` (diganti: `inventory*`, `products.recipe*`, `suppliers*`, `purchases*`; dashboard menambah `lowStock`)
- `resources/views/inventory/index|show`, `recipes/show`, `suppliers/index`, `purchases/index|create|show`
- `resources/views/layouts/app.blade.php` (diganti: menu "Stok"), `dashboard.blade.php` (banner stok menipis), `products/index.blade.php` (tautan "Resep & HPP"), `settings/index.blade.php` (teks stok minus)

### File dibuat/diubah (S11)
- `database/migrations/2026_12_05_000002_create_finance_tables.php` (JALANKAN `php artisan migrate --force`, BUKAN migrate:fresh): `expense_categories` (+8 kategori bawaan), `expenses`, `cash_shifts`, `cash_movements`, `capital_entries`, `owner_withdrawals`
- `app/Models/`: `CashShift`, `CashMovement`, `ExpenseCategory`, `Expense`, `CapitalEntry`, `OwnerWithdrawal`
- `app/Services/CashShiftService.php` (ringkasan kas, buka/tutup shift), `FinanceReport.php` (laba rugi), `StockService.php` (diganti: `unit_cost` dicatat pada OUT_SALE, RETURN_SALE, WASTE agar HPP periode akurat)
- `app/Http/Controllers/ShiftController.php`, `FinanceController.php`, `ExpenseController.php`, `CapitalController.php`
- `app/Support/Permissions.php` (diganti: tambah `cash_shift.open`, `cash_shift.close`; default kasir baru ikut mendapat keduanya)
- `routes/web.php` (diganti: `shifts*` [izin cash_shift.open / close], `finance*` [Owner]; dashboard menambah `shift`)
- `resources/views/shifts/index|show`, `finance/index|profit|expenses|capital`; `layouts/app.blade.php` (menu "Kas" dan "Keuangan" [Owner]), `dashboard.blade.php` (kartu status shift)

### File dibuat/diubah (S12)
- `database/migrations/2026_12_05_000003_create_voucher_audit_backup_tables.php` (JALANKAN `php artisan migrate --force`, BUKAN migrate:fresh): `vouchers`, `audit_logs`, `backup_records`, dan kolom `orders.voucher_id`, `orders.voucher_code`
- `app/Models/Voucher.php`, `AuditLog.php`, `BackupRecord.php`
- `app/Services/VoucherService.php` (`evaluate`, `preview`, `consume` [kunci baris + tambah pemakaian], `release` [kembalikan kuota saat batal]), `OrderService.php` (diganti: voucher di `createFromPos` dan `createFromWeb`), `OrderWorkflow.php` (diganti: `release` voucher saat batal)
- `app/Support/Audit.php` (`Audit::log(action, description, subject, meta)`; kegagalan mencatat tidak mengganggu proses utama)
- `app/Http/Controllers/VoucherController.php`, `VoucherCheckController.php`, `AuditController.php`, `BackupController.php`
- Controller lama diganti (menambah `Audit::log`): `ProductController`, `OrderController`, `ExpenseController`, `CapitalController`, `ShiftController`, `StaffController`, `SettingsController`, `InventoryController`, `PurchaseController`, `AccountController`; `PosController` dan `PublicController` (validasi `voucher_code`, `voucherUrl`)
- `routes/web.php` (diganti: `POST /voucher` publik [throttle 20/menit] `web.voucher`; `POST /app/pos/voucher` `pos.voucher`; Owner: `vouchers*`, `audit`, `backup`, `backup.download`; dashboard menambah `lastBackup`)
- `resources/views/vouchers/index`, `audit/index`, `backup/index`; `pos/index.blade.php` dan `public/menu.blade.php` (diganti: kolom kode voucher), `dashboard.blade.php` (pengingat backup > 7 hari untuk Owner), `settings/index.blade.php` (tautan Voucher/Riwayat/Backup), `orders/show.blade.php` (tampilkan kode voucher)

### File dibuat/diubah (S12b)
- `app/Services/ReadinessService.php` (13 pemeriksaan otomatis: password bawaan, akun contoh, data toko `TBD_OWNER`, pajak/service, produk `[DUMMY]`, meja, resep, karyawan, backup, data pesanan uji, printer [manual], mode debug, HTTPS), `app/Http/Controllers/ReadinessController.php`, `resources/views/readiness/index.blade.php`
- `app/Console/Commands/CleanTestData.php` (`php artisan ovi:bersihkan-data-uji [--reset-stok] [--yes]`; wajib ketik `HAPUS DATA UJI`; mengosongkan pesanan, pembayaran, riwayat stok, shift/kas, pengeluaran, modal, penarikan, pembelian, audit log, riwayat backup; voucher `used_count` → 0; meja → AVAILABLE; produk/bahan/resep/akun/pengaturan tetap; stok bahan tidak berubah kecuali `--reset-stok`)
- `app/Console/Commands/SetPassword.php` (`php artisan ovi:atur-password {email}`; juga mengaktifkan akun; dicatat di audit log)
- `routes/web.php` (diganti: `readiness` [Owner]), `resources/views/settings/index.blade.php` (diganti: kartu "Kesiapan rilis")
- `PANDUAN_DEPLOY_HOSTING.md` (BUKAN file master; panduan umum hosting PHP+MySQL, jalur dengan/tanpa SSH, opsi document root; detail AnymHost belum diverifikasi)

### File dibuat/diubah (S12c — desain ulang UI/UX)
- `public/css/ovi.css` (BARU; lapisan desain global: token warna/bayangan, kartu, form, tombol, animasi sheet/toast, kerangka sidebar/topbar/bottomnav, kasir dua panel; dimuat setelah Tailwind, selector sengaja lebih spesifik)
- `app/Support/Icon.php` (BARU; `Icon::svg('nama', 'kelas')`, ±35 ikon garis: home, pos, orders, table, product, stock, cash, report, finance, staff, settings, more, user, logout, printer, search, plus, minus, x, trash, cart, bell, alert, check, tag, history, save, chevron, eye, lock, mail, cup, pin, clock, phone)
- `resources/views/layouts/app.blade.php` (DITULIS ULANG: sidebar [ikon saja di ≥768px, penuh di ≥1280px], bar atas blur + menu pengguna, bar bawah HP [Beranda/Kasir/Pesanan + "Lainnya"], lembar "Lainnya", toast sukses/gagal, lencana pesanan online menunggu; jembatan `OviPrint` tetap ada)
- `resources/views/layouts/public.blade.php` (ditulis ulang: header blur, footer 3 kolom), `public/home.blade.php` (hero, 3 langkah, kartu info), `public/menu.blade.php` (bar cari/kategori menempel, kartu produk baru, bar keranjang baru)
- `resources/views/auth/login.blade.php` (ditulis ulang: gradien, ikon, tombol lihat password, status "Memeriksa…")
- `resources/views/dashboard.blade.php` (ditulis ulang: sambutan + angka utama, pemberitahuan, akses cepat, grafik penjualan 7 hari) dan `routes/web.php` (diganti: data `week` untuk grafik)
- `resources/views/pos/index.blade.php` (diganti: pencarian + kategori menempel, kartu produk dengan lencana jumlah di keranjang dan "Pilihan", notifikasi "+1" saat tambah, bar keranjang baru, **layar ≥1024px: keranjang menjadi panel kanan permanen**), `settings/index.blade.php` (kartu alat dengan ikon)

### Database / migration
- Uang = bilangan bulat Rupiah (`unsignedBigInteger`). Selisih harga varian boleh negatif (`bigInteger`).
- Akun awal (WAJIB diganti nanti): `owner@ovicafe.local` / `Owner123!` (OWNER); `kasir@ovicafe.local` / `Kasir123!` (EMPLOYEE).
- Data dummy bertanda `[DUMMY]` dan `[TBD_OWNER]`: 3 kategori, 8 produk, varian Regular/Large, grup topping, 8 meja, settings default.

### Perintah penting yang sudah dijalankan
- S1: `composer create-project laravel/laravel`, `composer require livewire/livewire`, `npm install`, `npm run build`, `php artisan migrate`, `git init`, commit pertama.

### Error dan penyelesaian
- `npx cap add android` menjawab "android platform already exists": folder lama, tidak berbahaya, lalu Owner membatalkan Capacitor.
- `npm warn cleanup EPERM ... node_modules\ink`: peringatan Windows, abaikan.
- `node scripts/buat-apk.js` → "require is not defined in ES module scope": `package.json` Laravel berisi `"type": "module"`. Solusi: skrip diganti nama menjadi `scripts/buat-apk.cjs` (jalankan `node scripts/buat-apk.cjs`).
- `flutter build apk --release` gagal di `:webview_flutter_android:lintVitalAnalyzeRelease` (`NoSuchMethodError List.removeLast()`): alat lint Android SDK 36 butuh Java 21, Owner memakai JDK 17. Solusi: `scripts/buat-apk.cjs` menambahkan blok di `build_app/android/build.gradle.kts` yang menonaktifkan task `lintVital*`; jika release tetap gagal, skrip otomatis membangun APK debug.
- S7b build gagal `:app:checkReleaseAarMetadata`: `permission_handler_android` (permission_handler 13.0.2) butuh compileSdk 37, proyek memakai 36. Solusi: `scripts/buat-apk.cjs` mengubah `compileSdk = 37` di `build_app/android/app/build.gradle.kts` (Android SDK Platform 37 sudah terpasang otomatis oleh Gradle).
- `rmdir ovi-temp` gagal karena `robocopy /MOVE` sudah menghapus folder sementara; tidak berdampak.

### Data Owner yang sudah diterima
(belum ada — semua masih `TBD_OWNER`)

### Keputusan baru (selain Bagian 0)
- Tabel `users` memakai login email (bawaan Laravel), bukan username.
- Permission dicek lewat `User::can_do('nama.permission')`.
- Nomor pesanan: tabel `order_number_sequences` (per tanggal), dibuat server di dalam transaksi pada S6.
- 2026-12-04: Owner meminta Flutter + tanpa Android Studio. Keputusan akhir: cangkang Flutter WebView dibangun LOKAL via terminal memakai Flutter + Android SDK yang sudah ada (lihat Bagian 0 dan 10); GitHub Actions hanya cadangan. Aplikasi POS tetap Laravel (bukan Flutter native).
- S5: gambar produk disimpan di `storage/app/public/products` dan disajikan lewat rute `/media/products/{file}` (tanpa `storage:link`, karena symlink sering gagal di Windows). Halaman produk memakai Blade + controller; Livewire baru dipakai di POS (S6). Varian dan modifier dihapus-buat ulang saat produk disimpan (aman: pesanan menyimpan snapshot nama/harga). Modifier diisi per baris `Nama | harga`.
- S6 rumus total: dasar = subtotal − diskon; service = dasar × service%; pajak = (dasar + service) × pajak%; total = dasar + service + pajak (semua dibulatkan ke Rupiah). Diskon hanya untuk Owner atau Karyawan dengan permission `pos.discount`.
- S6 pesanan kasir langsung `CONFIRMED`; "Simpan dulu, bayar nanti" → `payment_status` UNPAID (ditandai lunas di S7). Dine-in dengan meja → meja `OCCUPIED` (dibebaskan di S7 saat pesanan selesai/dibatalkan). Pelanggan boleh tanpa meja.
- S6: UI interaktif memakai Alpine.js via CDN (bukan Livewire) agar cepat dan tidak bergantung versi Livewire.
- S7 alur status: PENDING→CONFIRMED→PREPARING→READY→COMPLETED; pintasan COMPLETED dari CONFIRMED/PREPARING/READY. COMPLETED hanya jika `payment_status` PAID. Batal hanya dari status aktif, alasan wajib; pesanan PAID yang dibatalkan jadi REFUNDED (uang dikembalikan manual oleh kasir). Meja kembali AVAILABLE saat pesanan selesai/batal dan tidak ada pesanan aktif lain di meja itu.
- S7 cetak: dialog (Struk / KOT / Keduanya / Batal) mencatat `print_jobs` (result REQUESTED) lalu membuka `/app/orders/{id}/print/{receipt|kot|both}?auto=1`. Di browser komputer dialog cetak browser terbuka otomatis; di dalam aplikasi HP (WebView) halaman hanya tampil sebagai pratinjau sampai S7b selesai. Ukuran kertas dari `settings.paper_width` (58/80). Pengaturan printer struk dan KOT terpisah dibuat di S8/S7b.
- S7b: pilihan printer (struk dan KOT terpisah) disimpan di HP (SharedPreferences: `printer_receipt_mac/name`, `printer_kot_mac/name`), bukan di server. Ukuran kertas (58/80) disimpan di server (`settings.paper_width`), diubah Owner di halaman Atur printer (`/app/printers`). Printer harus dipasangkan (pair) di Bluetooth HP dulu; aplikasi hanya menampilkan printer yang sudah dipasangkan (Bluetooth klasik/SPP).
- S7b: cetak hanya terjadi setelah pengguna memilih di dialog cetak (tidak ada auto-print). Kegagalan cetak dicatat `print_jobs.result = FAILED` dan tidak membuat transaksi ganda.
- S8: laporan berdasarkan TANGGAL PESANAN; "penjualan" = pesanan LUNAS yang tidak dibatalkan; pesanan UNPAID ditampilkan terpisah sebagai "belum dibayar". Laporan laba/rugi (HPP, biaya) baru di S11.
- S8: karyawan dibuat/diatur Owner di `/app/staff` (peran selalu EMPLOYEE; izin dipilih dari `Permissions::active()`); akun tidak dihapus, hanya dinonaktifkan. Owner tidak muncul di daftar karyawan; Owner mengganti password lewat "Akun". Dashboard memperingatkan jika password masih bawaan (`Owner123!` / `Kasir123!`).
- S8: meja boleh dinonaktifkan (tidak muncul di kasir) atau dihapus bila belum pernah dipakai pesanan. Status meja AVAILABLE ditolak jika masih ada pesanan aktif.
- S9: pesanan website selalu `PENDING` + `UNPAID` (staf mengonfirmasi lewat `OrderWorkflow`, pembayaran dikonfirmasi kasir; tidak ada verifikasi pembayaran otomatis). `source` = `QR_TABLE` bila pelanggan datang lewat QR meja (token meja disimpan di sesi server), selain itu `WEBSITE`. Jenis layanan web: meja QR → DINE_IN; tanpa meja → TAKEAWAY atau DELIVERY (ongkir dikonfirmasi kafe lewat telepon/WhatsApp, belum ada hitungan ongkir di sistem). Diskon tidak tersedia untuk pelanggan. Pelacakan: kode pesanan + 9 angka terakhir nomor HP. Anti-penyalahgunaan: throttle, kolom jebakan bot `website`, maksimal 3 pesanan PENDING per nomor HP per jam, qty maks 20 per item. Pengaturan `online_ordering` ('1' default) menutup/membuka pemesanan online.
- S9: halaman `/` untuk browser menampilkan website; untuk WebView aplikasi HP (User-Agent berisi `; wv)`) langsung redirect ke `/app` — jadi APK tidak perlu dibuat ulang. Link login staf ada di footer website (`/login`). **[DIGANTI revisi 9: tautan itu akan dihapus; rute `/login` tetap ada karena dipakai APK. Lihat CHECKPOINT.]**
- S9: QR meja berisi `url('/t/{qr_token}')` berdasarkan host saat halaman `/app/tables/qr` dibuka; cetak QR final SETELAH domain produksi aktif. QR dirender di browser memakai qrcodejs (CDN cdnjs).
- S10 penyederhanaan (disengaja, bisa diperluas nanti): satuan bahan = teks bebas pada kolom `ingredients.unit` (tidak ada tabel `units`; resep, stok, pembelian memakai satuan yang sama); resep satu per produk (tabel `recipe_items` saja, tanpa tabel `recipes`) dan SEMUA varian memakai resep yang sama; topping/modifier BELUM mengurangi stok; opname dan bahan terbuang dicatat sebagai pergerakan di `stock_movements` (tipe ADJUST/WASTE, tidak ada tabel `stock_adjustments`/`waste_records`); penerimaan barang terjadi pada pembelian itu sendiri (tidak ada tabel `goods_receipts`; satu pembelian diterima sekali, semua bahan sekaligus); pembayaran utang supplier dicatat di `purchase_payments` dan akan dihubungkan ke laporan keuangan di S11.
- S10 aturan stok: stok berkurang saat pesanan CONFIRMED (pesanan kasir langsung; pesanan web saat staf konfirmasi) sesuai resep; kembali saat dibatalkan (hanya yang pernah dikurangi, tidak ganda). Jika stok tidak cukup dan `allow_negative_stock` = '0' (bawaan), konfirmasi/penjualan DITOLAK dengan pesan jelas (pesanan kasir tidak tersimpan). Produk tanpa resep tidak mengurangi stok. Pesanan lama (sebelum S10) tidak punya pergerakan stok sehingga pembatalannya tidak mengembalikan stok.
- S10 biaya: `ingredients.cost_per_unit` = harga rata-rata tertimbang per satuan (decimal 4 desimal — satu-satunya pengecualian aturan "uang bulat Rupiah"; HPP produk dibulatkan ke Rupiah saat ditampilkan). Dihitung ulang tiap "Terima barang"; stok negatif dianggap 0 saat menghitung rata-rata. Pembelian ditulis dengan jumlah (satuan bahan) dan HARGA TOTAL per baris.
- S11 kas laci: kas seharusnya = kas awal + penjualan TUNAI selama shift + kas masuk − kas keluar. Penjualan tunai = pembayaran CASH (`payments.created_at` dalam jendela shift) pada pesanan tidak dibatalkan; pembatalan pesanan yang sudah dibayar dianggap dikembalikan saat itu juga (batas: pembatalan di shift berbeda dari pembayaran akan membuat selisih). Hanya SATU shift boleh terbuka pada satu waktu (satu laci). Shift TIDAK diwajibkan sebelum berjualan (hanya pengingat di beranda). Membuka/melihat/mencatat kas butuh `cash_shift.open`; menutup butuh `cash_shift.close` (beri keduanya ke kasir).
- S11 pengeluaran: sumber dana "kas laci" mewajibkan shift terbuka dan otomatis membuat kas keluar di shift itu; pengeluaran dari kas laci tidak bisa dihapus (koreksi lewat kas masuk). Pengeluaran sumber lain boleh dihapus. Belum ada audit log (S12).
- S11 laba rugi: Penjualan bersih = subtotal − diskon pesanan LUNAS tidak dibatalkan (tanggal pesanan); pajak dan service charge = titipan, ditampilkan sebagai catatan, tidak jadi pendapatan. HPP = Σ(−qty_change × unit_cost) dari `stock_movements` tipe OUT_SALE + RETURN_SALE pada periode (tanggal stok keluar, bukan tanggal pesanan); produk tanpa resep dan pesanan sebelum S10 → HPP 0. Biaya operasional = pengeluaran (tanggal pengeluaran) + bahan terbuang (WASTE × biaya). Laba bersih = penjualan bersih − HPP − biaya operasional. Bukan biaya/pendapatan: pembelian bahan (lewat HPP), pembayaran utang supplier, modal masuk, penarikan Owner. Pembayaran utang supplier BELUM menjadi pengeluaran kas laci (catat kas keluar manual bila diambil dari laci).
- S12 voucher: satu voucher per pesanan; tidak bisa digabung dengan diskon manual (kasir) — server menolak bila keduanya dikirim. Kode disimpan HURUF BESAR. Pemeriksaan: aktif, tanggal mulai/berakhir (inklusif, zona Asia/Jakarta), kuota (`used_count` < `usage_limit`), minimal belanja (dihitung dari subtotal sebelum diskon), potongan % dibatasi `max_discount`, tidak melebihi subtotal. Pemeriksaan resmi dan penambahan `used_count` terjadi saat pesanan disimpan (kunci baris); tombol "Pakai" hanya pratinjau. Voucher ber-kuota dikembalikan saat pesanan dibatalkan. Kasir tidak butuh izin `pos.discount` untuk memakai voucher. Promo otomatis (tanpa kode) dan voucher per pelanggan BELUM ada (tabel `promotions` tidak dibuat).
- S12 audit log: dicatat — ubah/hapus/nonaktif produk (termasuk perubahan harga), batal dan lunas pesanan, pengeluaran, modal, penarikan, buka/tutup shift (termasuk selisih), tambah/ubah/nonaktif karyawan (termasuk perubahan izin), ubah pengaturan, koreksi stok, terima/batal/bayar pembelian, voucher, unduh backup, ganti password sendiri. Tidak dicatat: login, penjualan biasa, perubahan kategori/topping/meja/supplier. Tidak ada fitur ubah/hapus catatan di aplikasi. Hanya Owner yang melihat (`/app/audit`).
- S12 backup: file `.sql` dibuat murni dengan PHP (tanpa `mysqldump`; cocok untuk hosting), mencakup semua tabel kecuali `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Dari browser komputer (unduhan dari WebView aplikasi HP belum didukung cangkang Flutter). Pemulihan manual lewat HeidiSQL/phpMyAdmin (Run SQL file). Aplikasi tidak menyediakan tombol restore. Dashboard mengingatkan Owner bila backup terakhir > 7 hari atau belum pernah.
- S12b: halaman Kesiapan rilis hanya membantu (bukan penghalang); tanda ⚠️ boleh diabaikan bila disengaja. Pemeriksaan printer tidak bisa dilakukan server (pilihan printer ada di HP). Perintah pembersih data uji sengaja destruktif dan berhati-hati: konfirmasi ketik teks, peringatan khusus di produksi, disarankan backup dahulu. Jalur pindah ke hosting tanpa SSH: bersihkan data uji → unduh backup → impor `.sql` lewat phpMyAdmin (tabel `migrations` ikut terbawa sehingga Laravel menganggap sudah termigrasi). Menggeser aplikasi HP ke domain baru: matikan server laptop → layar gagal terhubung → "Ubah alamat server" (atau hapus data aplikasi). Usulan perbaikan cangkang: tombol "Ubah alamat server" permanen (perlu build APK sekali).
- S12c aturan desain (WAJIB diikuti halaman baru): warna merek tetap `espresso/deep/cream/caramel/warm`; kartu = `bg-white border border-cream rounded-xl|2xl` (bayangan dan radius ditambahkan otomatis oleh `ovi.css`); tombol utama = `bg-caramel` (gradien otomatis), sekunder = `bg-espresso` / `bg-cream`; input memakai elemen biasa (tinggi ≥44px, fokus emas otomatis); ikon lewat `Icon::svg` (hindari emoji baru di navigasi); teks uang memakai angka tabular (otomatis); halaman staf harus `@extends('layouts.app')` (konten di dalam `<main>` agar CSS berlaku); sheet/modal memakai pola `fixed inset-0 z-50` + panel `absolute bottom-0` agar dapat animasi otomatis. Titik henti responsif: `md` ≥768px = sidebar ikon; `lg` ≥1024px = kasir dua panel; `xl` ≥1280px = sidebar penuh. Hindari `transform`/`filter` pada elemen pembungkus `fixed`.
- S12c: perubahan murni tampilan (tanpa perubahan logika bisnis/database). Aplikasi HP tidak perlu dibangun ulang. Peningkatan cangkang yang masih opsional (butuh build APK sekali): kunci ukuran teks WebView 100% (agar pembesaran font Android tidak merusak tata letak), tombol "Ubah alamat server" permanen, unduhan file, splash/ikon aplikasi dengan logo asli.
- Tailwind lewat CDN (`cdn.tailwindcss.com`) agar tidak perlu `npm run build` tiap perubahan; warna brand didefinisikan di `tailwind.config` di layout (espresso, deep, cream, caramel, warm). Ganti ke Vite saat deploy (S14).
- Setiap halaman baru: `@extends('layouts.app')` dan route dengan middleware `EnsurePermission` atau `EnsureOwner`.

### Risiko / blocker
- Printer Bluetooth: kompatibilitas plugin belum diketahui (menunggu merek/model printer Owner).
- Build APK lokal bergantung pada Flutter + Android SDK + lisensi Android yang benar; jika gagal, minta Owner menempel output terminal. GitHub Actions tersedia sebagai cadangan.
- Tampilan baru belum diperiksa visual di perangkat sungguhan oleh Claude (tidak ada akses layar). Owner diminta memeriksa di HP, tablet (jika ada), dan laptop; laporkan bagian yang terpotong/tumpang tindih beserta tangkapan layar.
- Unduh backup dari aplikasi HP (WebView) belum diuji/didukung; gunakan browser komputer. Jika dibutuhkan, tambahkan penanganan unduhan di cangkang Flutter.
- Laporan laba rugi bergantung pada kelengkapan resep dan harga bahan; selama resep belum lengkap, laba terlihat lebih besar dari kenyataan.
- Jika stok bahan belum diisi tetapi resep sudah dibuat dan stok minus tidak diizinkan, kasir akan ditolak menjual produk itu. Urutan aman: tambah bahan + stok awal → buat resep → baru jual.
- Paket `print_bluetooth_thermal` dan `permission_handler` belum diuji dengan Flutter 3.50.1 + printer Owner; jika `flutter build` gagal atau printer tidak mau cetak, minta Owner menempel output/pesan error.
- Unggah gambar dari dalam APK (WebView) belum terverifikasi; jika tombol pilih file tidak berfungsi di HP, unggah gambar lewat browser laptop. Perbaikan di cangkang Flutter dapat dilakukan belakangan.
- PHP 8.5 sangat baru; jika ada paket yang menolak, sesuaikan versi paket.

### NEXT EXACT STEP
**Setelah Owner melaporkan hasil pemeriksaan tampilan S12c (kirim tangkapan layar bila ada yang janggal):** perbaiki masalah tampilan yang dilaporkan (prioritas: kasir di HP kecil 360px, menu bar bawah/Lainnya, dashboard, website pelanggan) dengan perubahan kecil pada `public/css/ovi.css` atau view terkait; lalu tandai S12c `[x]`. **Berikutnya S14 Deploy:** minta Owner menyebutkan NILAI pastinya — (1) nama domain, (2) angka versi PHP di hosting (mis. 8.2/8.3), (3) bila hosting punya pemilih versi PHP, versi tertinggi yang tersedia, (4) apakah document root bisa diarahkan ke `public` — lalu pandu satu langkah per giliran memakai `PANDUAN_DEPLOY_HOSTING.md`; periksa kecocokan versi PHP dengan `composer.json` dan folder `vendor` (laptop memakai PHP 8.5.8; bila PHP hosting lebih rendah, bangun ulang `vendor` dengan `composer config platform.php <versi hosting>` lalu `composer update --no-dev` dan uji). Setelah live: aplikasi HP diarahkan ke domain (layar gagal-terhubung → "Ubah alamat server"), cetak ulang QR meja dari domain, jadwalkan backup. **Opsional setelahnya:** cangkang Flutter v1.2 (kunci ukuran teks, tombol alamat server, unduhan file, ikon/splash logo asli) → `node scripts/buat-apk.cjs`; uji printer asli (S7b); S13 offline hanya bila diminta.

---
**Akhir MASTER SPECIFICATION OVI CAFE POS v2.0**
