# Keamanan sebelum hosting (Langkah 7x)

## 1. Isi `.env` di server (WAJIB)
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN-ANDA
SESSION_SECURE_COOKIE=true
SESSION_DRIVER=database
APP_KEY=            # buat BARU di server: php artisan key:generate (jangan salin dari komputer sendiri)
DB_PASSWORD=        # kata sandi database yang kuat, bukan kosong, bukan "root"
```
- Jangan pernah mengunggah `.env` ke GitHub atau membuka `.env` lewat web.
- Document root hosting harus mengarah ke folder `public` (bukan folder proyek).
- Aktifkan SSL/HTTPS di panel hosting dan nyalakan "Force HTTPS" bila ada.

## 2. Setelah pertama kali online
1. Login dengan akun bawaan. Aplikasi akan MEMAKSA ganti password (hanya di server produksi).
2. Ganti juga **email login** (Akun saya, bagian bawah). Email bawaan `owner@ovicafe.local` mudah ditebak.
3. Nonaktifkan akun contoh `kasir@ovicafe.local` (menu Karyawan) dan buat akun karyawan asli.
4. Buka menu **Kesiapan**: semua baris merah harus nol sebelum dibuka untuk umum.
5. Isi Jam buka, Catatan QRIS, Catatan transfer di Pengaturan.
6. Jalankan `php artisan ovi:bersihkan-data-uji` (setelah backup) bila ada pesanan percobaan.

## 3. APK (Langkah 7z, versi 1.4.2+7; wajib dibangun ulang)
- Alamat di internet WAJIB `https://domain-anda` (APK menolak `http://` untuk alamat publik). `http://` hanya diterima untuk WiFi kafe (192.168.x, 10.x, 172.16-31.x, localhost, *.local).
- Hanya situs OVI sendiri yang tampil di dalam APK dan boleh memanggil printer (`OviPrinter`). Tautan lain (WhatsApp, Maps, dll.) dibuka di aplikasi luar.
- Cadangan otomatis data aplikasi dimatikan (`allowBackup=false`).
- Pakai alamat yang PERSIS sama dengan domain situs (mis. bila situs dialihkan ke `www.`, isi `https://www.domain-anda`), kalau tidak tautan internal dianggap situs lain dan dibuka di luar aplikasi.
- Batas yang tetap ada: manifest masih `usesCleartextTraffic=true` (Android tidak bisa membatasi http per rentang IP); penolakan http untuk alamat publik dilakukan di dalam aplikasi.

## 4. Yang sengaja tidak dilakukan
- Content-Security-Policy ketat untuk skrip: aplikasi memakai skrip inline dan Alpine, sehingga aturan ketat akan merusak halaman. Yang dipasang: anti-clickjacking, nosniff, referrer, HSTS, batasan form/base/object.
- Bila hosting berada di belakang proxy/Cloudflare dan alamat IP di Audit tampak sama semua, perlu pengaturan "trusted proxies" (butuh `bootstrap/app.php` di server).
