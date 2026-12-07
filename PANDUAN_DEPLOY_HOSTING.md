# Panduan Memasang OVI CAFE POS di Hosting

Panduan ini umum untuk hosting PHP + MySQL (cPanel atau sejenisnya). **Detail yang berbeda-beda tiap hosting (lokasi menu, versi PHP, ada tidaknya SSH) harus dicek di panel hosting Anda.** Jika bingung, kirimkan tangkapan layar ke Claude.

> Panduan ini bukan file master. Catatan keputusan proyek tetap di `MASTER_SPECIFICATION_OVI_CAFE_POS.md`.

---

## 0. Data yang dibutuhkan lebih dulu

Tanyakan/cek di hosting (kirim jawabannya ke Claude agar langkahnya dipastikan):

1. **Domain** yang dipakai (mis. `kafeovi.com`) dan sudah mengarah ke hosting.
2. **Versi PHP** yang tersedia di hosting (dan apakah bisa dipilih per domain). Bandingkan dengan syarat di `composer.json` bagian `"require" → "php"`.
3. Ada **akses SSH / Terminal**? (Jika tidak ada, pakai jalur "tanpa SSH" di bawah.)
4. Bisa membuat **database MySQL** + **phpMyAdmin**?
5. **SSL gratis (HTTPS)** tersedia dan bisa diaktifkan?
6. Bisa mengarahkan **document root** domain ke folder `public`? (Ideal. Jika tidak, ada jalur alternatif.)
7. **Ekstensi PHP** standar Laravel aktif: `ctype, curl, dom, fileinfo, json, mbstring, openssl, pdo_mysql, tokenizer, xml`.

---

## 1. Persiapan di laptop

1. **Bersihkan data uji** (jika semua pesanan di database hanya percobaan). Di terminal VS Code:
   ```text
   php artisan ovi:bersihkan-data-uji
   ```
   Perintah ini meminta Anda mengetik `HAPUS DATA UJI`. Produk, bahan, resep, akun, dan pengaturan tidak ikut terhapus. Setelah itu lakukan **opname stok** di menu Stok bila perlu.
2. **Buka halaman Kesiapan rilis** (Pengaturan → ✅ Kesiapan rilis) dan perbaiki yang bertanda ⛔.
3. **Ganti password** Owner dan nonaktifkan akun contoh.
4. **Unduh backup** (Pengaturan → Backup → Unduh) dari browser komputer. File `.sql` ini nanti dipakai untuk memindahkan data ke hosting.
5. **Siapkan folder aplikasi untuk diunggah**: seluruh isi folder proyek **kecuali** `node_modules`, `.git`, `build_app`, `android`, `ovi-cafe-pos.apk`, dan file `.env`. Pastikan folder `vendor` ikut. Jika hosting punya PHP yang lebih rendah dari laptop (8.5), beri tahu Claude — `vendor` mungkin perlu dibuat ulang untuk versi PHP hosting.
6. **Foto produk**: gambar yang sudah diunggah ada di `storage/app/public/products`. Folder ini **harus ikut diunggah** ke lokasi yang sama.

---

## 2. Di hosting

1. **Buat database MySQL** dan catat: nama database, nama pengguna, password, dan host (biasanya `localhost`).
2. **Unggah** file aplikasi (File Manager / FTP / SSH).
3. **Atur document root** (pilih salah satu):
   - **Opsi A (disarankan):** arahkan domain ke folder `public` milik aplikasi.
   - **Opsi B (jika document root tidak bisa diubah):** taruh aplikasi **di luar** `public_html` (mis. `/home/akun/ovi-app`), salin **isi** folder `public` ke `public_html`, lalu buka `public_html/index.php` dan ubah dua jalur `__DIR__.'/../...'` agar menunjuk ke folder aplikasi, misalnya `__DIR__.'/../ovi-app/vendor/autoload.php'` dan `__DIR__.'/../ovi-app/bootstrap/app.php'`. Pastikan file `.htaccess` dari `public` ikut tersalin.
4. **Buat file `.env`** di folder aplikasi (jangan taruh di folder yang bisa diakses web). Isi minimal:
   ```text
   APP_NAME="OVI CAFE POS"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://DOMAIN-ANDA
   APP_KEY=...            # salin PERSIS dari .env laptop (jangan dibuat baru)
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=...        # dari langkah 1
   DB_USERNAME=...
   DB_PASSWORD=...

   SESSION_SECURE_COOKIE=true
   ```
   Sisanya ikuti `.env` di laptop. **Jangan membagikan isi `.env` ke siapa pun**, terutama `APP_KEY` dan password database.
5. **Isi database:**
   - **Dengan SSH:** di folder aplikasi jalankan `php artisan migrate --force`, lalu (hanya untuk membuat akun dan pengaturan awal di database kosong) `php artisan db:seed --class=UserSeeder --force` dan `php artisan db:seed --class=SettingSeeder --force` — **segera ganti password bawaannya**. (Jangan jalankan `db:seed` tanpa `--class`, karena akan memasukkan produk contoh.)
   - **Tanpa SSH (disarankan agar data ikut pindah):** buka **phpMyAdmin** → pilih database baru → tab **Import** → pilih file backup `.sql` dari langkah 1.4. Semua tabel dan data (termasuk akun, produk, resep) langsung tersedia.
6. **Izin folder:** `storage` dan `bootstrap/cache` harus bisa ditulis oleh server (biasanya 755 atau 775; sesuaikan dengan hosting).
7. **Aktifkan SSL** (HTTPS) di panel hosting, lalu pastikan alamat `https://DOMAIN-ANDA` terbuka.
8. **Dengan SSH (opsional, mempercepat):**
   ```text
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Jika nanti mengubah `.env`, jalankan `php artisan config:clear` dulu.

---

## 3. Uji setelah terpasang

1. Buka `https://DOMAIN-ANDA` — website pelanggan tampil.
2. Buka `https://DOMAIN-ANDA/login`, masuk sebagai Owner.
3. Buka **Pengaturan → ✅ Kesiapan rilis**. Perbaiki ⛔ (terutama password, debug, HTTPS).
4. Buat 1 pesanan percobaan di Kasir, cek struk, lalu batalkan/bersihkan sesuai kebutuhan.
5. Coba pesan dari website di HP lain, dan lacak pesanannya.

---

## 4. Mengarahkan aplikasi HP ke hosting

Aplikasi HP menyimpan alamat server (saat ini alamat laptop). Untuk menggantinya **tanpa membuat APK baru**:

- **Cara 1 (disarankan):** matikan dulu server di laptop (atau matikan Wi-Fi laptop). Buka aplikasi di HP — muncul layar "Tidak dapat terhubung ke server". Ketuk **Ubah alamat server**, isi `https://DOMAIN-ANDA`, lalu **Simpan dan buka**.
- **Cara 2:** Pengaturan HP → Aplikasi → OVI CAFE POS → Penyimpanan → **Hapus data**, lalu buka aplikasi dan isi alamat baru. *Catatan: pilihan printer di HP ikut terhapus, jadi pilih ulang di "Atur printer".*

Lakukan di semua HP yang dipakai kasir. (Jika ingin tombol "Ubah alamat server" tersedia selalu di dalam aplikasi, Claude bisa menambahkannya — perlu membuat APK baru satu kali.)

---

## 5. Setelah rilis

- **Cetak ulang QR meja** dari `https://DOMAIN-ANDA/app/tables/qr` (QR lama berisi alamat laptop).
- **Backup rutin:** menu Pengaturan → Backup, minimal setiap hari setelah tutup. Simpan salinannya di tempat lain (flashdisk / Google Drive).
- **Memperbarui aplikasi nanti:** (1) backup dulu, (2) unggah file baru dari Claude (timpa), (3) jalankan `php artisan migrate --force` bila ada tabel baru (atau minta Claude cara tanpa SSH), (4) `php artisan config:clear` bila perlu.
- Pastikan **tidak ada** yang bisa membuka file `.env` lewat browser (mis. coba buka `https://DOMAIN-ANDA/.env` — harus gagal/404).
- Lupa password Owner: di server dengan SSH jalankan `php artisan ovi:atur-password email@owner`. Tanpa SSH, minta bantuan Claude.

---

## 6. Jika ada masalah

| Gejala | Yang dicek |
|---|---|
| Halaman putih / error 500 | Buka `storage/logs/laravel.log` (bagian paling bawah) lalu kirim ke Claude. Cek juga izin folder `storage` dan `bootstrap/cache`. |
| Error soal versi PHP / "platform check" | Versi PHP hosting lebih rendah dari yang dibutuhkan `vendor`. Beri tahu Claude versi PHP hosting. |
| "No application encryption key" | `APP_KEY` di `.env` kosong/salah. Salin dari `.env` laptop. |
| Semua halaman 404 kecuali beranda | `.htaccess` dari folder `public` belum ikut, atau `mod_rewrite` mati. |
| Tidak bisa login padahal password benar | Cek `APP_URL`, `SESSION_SECURE_COOKIE` (harus HTTPS), dan bersihkan cache (`php artisan config:clear`). |
| Gambar produk tidak muncul | Folder `storage/app/public/products` belum diunggah, atau izinnya salah. |
| Tampilan polos tanpa warna | Perangkat butuh internet untuk memuat komponen tampilan (Tailwind/Alpine via CDN). |
