# CHECKPOINT OVI CAFE POS

Diperbarui: 2026-12-09 (revisi 10) · Lokasi: `C:\laragon\www\ovi-cafe-pos\serah-terima\`

**ATURAN PEMELIHARAAN:** folder `serah-terima/` SELALU diperbarui oleh Claude pada setiap giliran yang mengubah apa pun, dan ikut di dalam ZIP update yang SAMA (bukan ZIP terpisah). Owner tidak perlu mengedit isinya.

## Rancangan dan tujuan (dikonfirmasi Owner 2026-12-09, WAJIB dipatuhi)

1. **Website** = halaman beranda/landing page kafe + sistem pemesanan pelanggan yang terintegrasi dengan APK (pesanan website masuk ke daftar pesanan staf; sudah ada sejak S9).
2. **Website tidak boleh punya tautan ke halaman login** (hapus "Masuk staf" di footer). Rute `/login` tetap ada karena dipakai APK; hanya tautannya yang dihapus.
3. **APK = sistem POS.** Semua pengelolaan (kasir, pesanan, produk, meja, laporan, karyawan, pengaturan, dll.) dilakukan di APK. WebView APK langsung masuk ke `/app` (sudah ada).
4. **Halaman login tidak boleh punya tombol Kembali.**
5. **Perbaikan UI/UX adalah LANGKAH TERAKHIR sebelum hosting.**
6. Urutan: Langkah 6 → Langkah 7 → Langkah 8 (hosting). Satu langkah per giliran. Owner berkata "jangan lanjut dulu" pada revisi 9: tunggu Owner membalas "lanjut".

## Posisi nyata

* S0–S12b: selesai. S12c (desain ulang UI): selesai. S12d: dibatalkan.
* Langkah 1 (scrollbar + tombol Kembali): selesai.
* Langkah 2 (logo web/app/login/favicon): selesai. Ikon/splash APK belum (butuh build APK sekali, digabung di akhir Langkah 7).
* Langkah 3 (struk mirip contoh + logo thermal): selesai pada tampilan. Cetak thermal Bluetooth asli belum diuji (S7b). Bila printer bermasalah dengan gambar: ubah `PRINT_LOGO = true` menjadi `false` di `app/Services/EscPos.php`.
* Langkah 4 (alamat/HP kafe): selesai. Migration `2026_12_09_000001_isi_data_toko_ovi_cafe.php`. Sisa `TBD_OWNER` di Pengaturan: Jam buka, Catatan QRIS, Catatan transfer (Owner isi sendiri).
* Langkah 5 (beranda website lengkap): selesai, Owner: "SUDAH SESUAI" (2026-12-09). Beranda: hero, Tentang kami (setting `about_text`, diubah di Pengaturan > Tentang kafe), chip kategori, Menu pilihan (maks. 6), cara pesan, lokasi + Google Maps, jam buka, kontak/WhatsApp. Migration `2026_12_09_000002_tambah_teks_tentang_kafe.php`. File: `PublicController.php`, `SettingsController.php`, `public/home.blade.php`, `settings/index.blade.php`, `SettingSeeder.php`.
* Langkah 6 (rapikan sesuai rancangan): DIKIRIM, menunggu konfirmasi Owner. File berubah: `resources/views/layouts/public.blade.php` (tautan "Masuk staf" di footer dihapus), `resources/views/auth/login.blade.php` (tombol Kembali dihapus; tautan "halaman pemesanan" di teks bawah juga dihapus, sisa teks "Khusus staf kafe."). `resources/views/welcome.blade.php` (bawaan Laravel, ada tautan login) tidak dipakai rute mana pun, dibiarkan. Rute `/login` dan redirect APK ke `/app` tidak diubah. Belum dijalankan di sini (sandbox tanpa PHP).
* Revisi 9: tidak ada perubahan kode; hanya rancangan baru, aturan kerja baru, dan folder `serah-terima/` dibentuk (berkas serah-terima dipindah dari root proyek ke `serah-terima/`).
* S13 offline: belum. S14 hosting: belum.

## Daftar langkah

1. [x] Scrollbar, tombol Kembali (Langkah 1)
2. [x] Logo (Langkah 2)
3. [x] Struk mirip contoh (Langkah 3)
4. [x] Alamat/HP kafe (Langkah 4)
5. [x] Beranda website lengkap (Langkah 5)
6. [~] **Langkah 6: rapikan sesuai rancangan (DIKIRIM, menunggu konfirmasi Owner; lihat Posisi nyata).** (a) Hapus tautan "Masuk staf" di `resources/views/layouts/public.blade.php` (baris footer, sekitar baris 65). (b) Hapus tombol Kembali di `resources/views/auth/login.blade.php` (sekitar baris 34). (c) Periksa `resources/views/welcome.blade.php` (bawaan Laravel, ada tautan login; kemungkinan tidak terpakai, cek rute `/`) dan cari tautan lain ke `route('login')` di halaman publik. (d) Biarkan rute `/login` dan redirect APK ke `/app`. Kecil, satu giliran.
7. [ ] **Langkah 7: perbaikan UI/UX (langkah terakhir sebelum hosting).** Modernkan halaman menu + pesan + lacak pelanggan, login, dashboard, kasir, dan halaman staf lain. Boleh dipecah 7a/7b/7c bila besar, tetap satu per giliran. Akhir Langkah 7: ikon/splash logo APK (butuh `node scripts/buat-apk.cjs` + `cd build_app && flutter install && cd ..`).
8. [ ] **Langkah 8: hosting AnymHost (S14).** Butuh: nilai domain, versi PHP, apakah document root bisa ke folder `public` (Owner lihat di cPanel). Cari dokumentasi resmi AnymHost; jangan mengarang. Saat itu QR meja dicetak ulang dengan domain produksi, dan alamat server APK diganti ke domain HTTPS.
9. [ ] Menyusul: uji printer Bluetooth asli (S7b), offline (S13, hanya bila Owner minta).

## Data Owner

* Alamat: Kp. Mampelem, Ds. Matagara, Tigaraksa, Kab. Tangerang, Banten
* HP: 085691403881
* Logo: lingkaran tipis + "ovi cafe" serif huruf kecil, hitam putih
* Lingkungan: PHP 8.5.8, Windows + Laragon, terminal Cmder, branch master, Flutter lewat terminal (tanpa Android Studio), `build_app/` dipakai untuk pasang APK
* IPv4 laptop yang terlihat Owner (2026-12-09): `192.168.56.1` dan `192.168.100.65`. Dugaan Claude (belum dikonfirmasi): `192.168.100.65` adalah yang satu jaringan dengan HP, `192.168.56.1` biasanya adaptor virtual. IP bisa berubah; cek ulang dengan `ipconfig | findstr IPv4`. Alamat server di APK: `http://IP:8000` (bukan `https`).

## Catatan penting dan aturan dari Owner

* Pakai `&&`, jangan `;` di terminal Owner. Cmder = cmd.
* **JANGAN menyuruh Owner memindahkan ZIP unduhan ke folder `www`.** Ekstrak langsung dari Downloads: `cd C:\laragon\www\ovi-cafe-pos && powershell -Command "Expand-Archive -Force '%USERPROFILE%\Downloads\langkahN.zip' ."`
* Arahan harus benar dan detail. Baca master dulu (terutama SPEC Bagian 10) sebelum memberi arahan APK/HP.
* **Satu ZIP per langkah**: berkas kode yang berubah + folder `serah-terima/` terbaru, dalam satu ZIP (`langkahN.zip`). Dilarang ZIP serah-terima terpisah.
* Kerjakan step by step, JANGAN sekaligus. Satu langkah per giliran.
* Cara melihat tampilan di laptop (terminal Laragon/Cmder, biarkan terbuka):
  `cd C:\laragon\www\ovi-cafe-pos && php artisan migrate && php artisan optimize:clear && git add . && git commit -q -m "Langkah N: judul" || echo lanjut && php artisan serve --host=0.0.0.0 --port=8000`
  Buka `http://127.0.0.1:8000`, Ctrl+F5. (`php artisan migrate` hanya bila ada migration baru.)
* Cara melihat tampilan di HP: HP dan laptop satu Wi-Fi; alamat server di APK = `http://IP-LAPTOP:8000`. Perubahan Laravel langsung terlihat tanpa build ulang APK. HANYA bila `mobile_src/` atau ikon/splash berubah, perbarui APK dulu (HP kabel USB): `cd C:\laragon\www\ovi-cafe-pos && node scripts/buat-apk.cjs && cd build_app && flutter install && cd ..`
* Cadangan sebelum tiap langkah: `cd C:\laragon\www\ovi-cafe-pos && git add -A && git commit -q -m "Sebelum langkah N" || echo lanjut`
* Claude selalu menyebut berkas mana yang berubah dan jujur bahwa kode belum dijalankan (sandbox tanpa PHP).

## Perintah mengemas proyek (untuk dikirim ke Claude baru)

```
cd C:\laragon\www\ovi-cafe-pos && tar -a -c -f ..\kirim-ke-claude.zip --exclude=public/storage --exclude=*.sqlite app config database resources routes public mobile_src scripts serah-terima composer.json package.json
```

Hasilnya `C:\laragon\www\kirim-ke-claude.zip`. Ini SATU-SATUNYA berkas yang perlu diberikan ke Claude baru (tanpa penjelasan). Syarat: folder `serah-terima` ada di proyek (dipasang dari ZIP update revisi 9).

## NEXT EXACT STEP

Tunggu Owner memasang `langkah6.zip` dan mengonfirmasi: (1) footer website tanpa "Masuk staf", (2) halaman `/login` tanpa tombol Kembali dan tanpa tautan ke website, (3) APK/HP masih langsung masuk ke login lalu `/app`. Setelah Owner puas, kerjakan **Langkah 7a** (UI/UX, mulai dari halaman menu + pesan + lacak pelanggan). Baca dulu `resources/views/public/menu.blade.php`, `track.blade.php`, `public/css/ovi.css` dari ZIP terbaru. Satu langkah saja per giliran; tunggu konfirmasi Owner.
