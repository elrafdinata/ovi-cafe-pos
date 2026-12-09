# CHECKPOINT OVI CAFE POS

Diperbarui: 2026-12-10 (revisi 16) · Lokasi: `C:\laragon\www\ovi-cafe-pos\serah-terima\`

**ATURAN PEMELIHARAAN:** folder `serah-terima/` SELALU diperbarui oleh Claude pada setiap giliran yang mengubah apa pun, dan ikut di dalam ZIP update yang SAMA (bukan ZIP terpisah). Owner tidak perlu mengedit isinya.

## PERAN CLAUDE (perintah Owner 2026-12-10, WAJIB)

Claude berperan sebagai **MASTER UI/UX**. Owner mengirim screenshot tampilan; bila tidak suka, Claude memperbaiki sesuai selera ahli: rapikan, percantik, pastikan responsif dan alur/logikanya benar. Owner menulis masalah bernomor. Urutan kerja: **APK (staf/kasir) dulu**, lalu website pelanggan. Hemat sesi: ubah seperlunya, jangan baca/tulis ulang berkas besar tanpa perlu. Langkah 7a Owner: "semuanya sudah sesuai".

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
* Langkah 6 (rapikan sesuai rancangan): selesai, Owner: "SUDAH SESUAI" (2026-12-09). Tautan "Masuk staf" di footer dan tombol Kembali di login dihapus.
* Langkah 7a: selesai, Owner: "semuanya sudah sesuai".
* Langkah 7b (perbaikan APK dari screenshot Owner), DIKIRIM `langkah7b.zip`, menunggu konfirmasi. Masalah #1: di Kasir, jendela pilih varian/topping tertutup menu bawah dan tombol "Tambah" tidak terlihat. Penyebab: `main { animation ... both }` di `ovi.css` membentuk lapisan tumpuk sehingga jendela z-50 berada di bawah bottom nav z-40. Perbaikan: `both` diganti `backwards`; baris qty+Tambah dibuat sticky di dasar jendela (pos/index dan public/menu). Berkas: `public/css/ovi.css`, `resources/views/pos/index.blade.php`, `resources/views/public/menu.blade.php`. Belum dijalankan.
* Langkah 7c (APK, dikirim `langkah7c.zip`, menunggu konfirmasi): #1 halaman Produk melebar keluar layar HP (baris cari + kategori + tombol tidak muat) -> baris cari dibuat grid 2 baris, tombol Kategori/Topping jadi grid 2 kolom tanpa emoji; #2 tombol "Atur printer" dihapus dari halaman Pesanan (`orders/index.blade.php`; rute `printers` tetap ada, tautan di `orders/show` dibiarkan). Berkas: `products/index.blade.php`, `orders/index.blade.php`.
* Langkah 7b dan 7c: Owner konfirmasi "sudah sesuai semua".
* Langkah 7d (APK, dikirim `langkah7d.zip`, menunggu konfirmasi): #1 semua tautan "← Kembali/← Produk/← Pengaturan/dst." di dalam halaman staf dihapus (20 berkas view), karena tombol Kembali di bilah atas (`layouts/app.blade.php`) sudah ada. Dibiarkan: tombol Kembali di `orders/print.blade.php` (halaman cetak berdiri sendiri tanpa bilah atas) dan "← Lebih baru" di paginasi audit. Untuk halaman yang kiri-kanannya tersisa tombol/lencana (orders/show, purchases/show, inventory/show, shifts/show) dibuat `justify-end`. #2 lonceng di bilah atas kini SELALU tampil dan membuka halaman baru `/app/notifications` (rute `notifications`, `NotificationController`, `app/Services/StaffNotices.php`, `resources/views/notifications/index.blade.php`). Isi: pesanan online menunggu (+ daftar 10 terbaru), stok menipis, backup (Owner), password bawaan (hasil cek disimpan di sesi), info shift. Lencana merah = jumlah item "urgent" (info shift tidak dihitung). Berkas: 20 view tadi + `layouts/app.blade.php`, `routes/web.php`. Sintaks PHP sudah di-lint; Blade belum dijalankan.
* Langkah 7e (dikirim `langkah7e.zip`, menunggu konfirmasi; belum dijalankan, sandbox tanpa PHP): #1 Laporan: tombol **Unduh Excel (.xlsx)** dan **PDF** + batang proporsi di metode bayar dan per hari. Dibuat TANPA paket composer: `app/Support/XlsxWriter.php` (butuh ekstensi PHP zip), `app/Support/PdfWriter.php` (Helvetica, ASCII), `app/Services/ReportExport.php` (data + isi: Excel 4 sheet Ringkasan/Produk/Per Hari/Daftar Pesanan; PDF ringkasan, rincian, metode, layanan, produk 15 teratas, per hari, daftar pesanan lunas maks. 400). `ReportController` ditulis ulang (+ `download`). Rute unduhan `reports.download` (`/app/reports/unduh/{format}`, middleware `web`+`signed`, tautan berlaku 15 menit) didaftarkan di `AppServiceProvider::boot` (BUKAN di routes/web.php, agar tidak menimpa routes/web.php Owner). Bila nanti memakai `route:cache` (hosting), pindahkan rute ke routes/web.php. WebView tidak bisa mengunduh: `mobile_src/lib/main.dart` kini membuka tautan `/reports/unduh/` di peramban HP lewat `url_launcher` (pubspec +`url_launcher`, versi 1.2.0+3) -> **WAJIB build ulang APK**. #2 Halaman Karyawan (`staff/index`, `staff/form`) didesain ulang: avatar, status, chip akses per kelompok, tombol rata tinggi, konfirmasi sebelum Nonaktifkan, form dengan kartu, tombol "Buat acak" password, paket izin cepat (Kasir / Kasir+Laporan / Semua / Kosongkan), izin dikelompokkan. `StaffController` tidak diubah. Catatan: ZIP `kirim-ke-claude` yang diterima di revisi 15 tampak dibuat SEBELUM 7d dipasang (layout masih lonceng bersyarat, tidak ada rute notifications, tautan "←" masih ada), jadi 7e sengaja TIDAK menyentuh `layouts/app.blade.php` dan `routes/web.php`. Form karyawan 7e tidak memuat tautan "← Kembali".
* Langkah 7e: Owner konfirmasi "7E SUDAH SELESAI" (2026-12-10).
* Langkah 7f (DIKIRIM `langkah7f.zip`, menunggu konfirmasi; perintah Owner: "perbarui tampilan pilihan di semua halaman"): tampilan bawaan Android untuk dropdown (`<select>`, kotak putih + tombol bulat hijau) dan tanggal/bulan (`type=date|month`, roda hitam) diganti lembar-bawah bergaya aplikasi di SEMUA halaman staf dan website. Berkas baru `public/js/ovi-picker.js` (mandiri, CSS-nya disuntik sendiri; elemen asli tetap ada tersembunyi sehingga formulir, validasi, Alpine x-model, controller TIDAK berubah; fitur: cari bila opsi >8, kalender Senin-pertama, batas min/max, "Hari ini"/"Hapus", pilih bulan/tahun, elemen dinamis dari Alpine ikut). Dipasang ke layout lewat skrip `scripts/pasang-picker.php` (menyisipkan satu baris `<script>` sebelum `</body>` di `layouts/app` dan `layouts/public`; idempoten; dipakai karena ZIP kiriman Owner BUKAN versi terbaru sehingga layout tidak boleh ditimpa). Juga: `resources/views/finance/index.blade.php` emoji diganti ikon garis `Icon::svg` + panah. Diuji di Chromium (Playwright) pada layar 412x915: semua lolos; PHP lint lolos; Blade belum dijalankan di Laravel. Tidak perlu build ulang APK (hanya Laravel/JS).
* Keputusan Owner 2026-12-10 untuk halaman Keuangan: emoji TIDAK perlu (dihapus); "Laba bersih" boleh tampil seperti sekarang (peringatan HPP=0 tidak diminta); halaman Keuangan (beranda) DISETUJUI; halaman Pembelian TIDAK diubah; halaman Modal & penarikan dan halaman Pengeluaran TIDAK DISETUJUI di tampilan HP: Owner minta bukan sekadar tampilan tetapi FITUR yang berguna bagi Owner. Pertanyaan Owner yang belum dijawab tuntas: tombol Excel/PDF juga di Laba rugi? (jawab: ya, usulan 7g).
* Usulan Langkah 7g (menunggu "lanjut" Owner): (a) Modal & penarikan: dua tab, kartu saldo (modal - penarikan), riwayat langsung di bawah formulir tab aktif, total per bulan; (b) Pengeluaran: pilih kategori dengan chip, total per kategori + batang proporsi, ganti bulan otomatis, kelola kategori dilipat; (c) Laba rugi: tombol Excel/PDF (pakai `ReportExport`/`XlsxWriter`/`PdfWriter` dari 7e), perbandingan dengan periode sebelumnya.
* Catatan: ZIP `kirim-ke-claude` revisi 13 yang diterima di revisi 16 lagi-lagi LAMA (tanpa 7d/7e: tidak ada notifications, XlsxWriter, dll.). Jangan menimpa `layouts/app.blade.php`, `routes/web.php`, `AppServiceProvider.php`, `ReportController.php`, `staff/*`. Minta Owner mengemas ulang dengan "Perintah mengemas proyek" sebelum langkah yang menyentuh berkas itu.
* Revisi 9: tidak ada perubahan kode; hanya rancangan baru, aturan kerja baru, dan folder `serah-terima/` dibentuk (berkas serah-terima dipindah dari root proyek ke `serah-terima/`).
* S13 offline: belum. S14 hosting: belum.

## Daftar langkah

1. [x] Scrollbar, tombol Kembali (Langkah 1)
2. [x] Logo (Langkah 2)
3. [x] Struk mirip contoh (Langkah 3)
4. [x] Alamat/HP kafe (Langkah 4)
5. [x] Beranda website lengkap (Langkah 5)
6. [x] **Langkah 6: rapikan sesuai rancangan (selesai).** (a) Hapus tautan "Masuk staf" di `resources/views/layouts/public.blade.php` (baris footer, sekitar baris 65). (b) Hapus tombol Kembali di `resources/views/auth/login.blade.php` (sekitar baris 34). (c) Periksa `resources/views/welcome.blade.php` (bawaan Laravel, ada tautan login; kemungkinan tidak terpakai, cek rute `/`) dan cari tautan lain ke `route('login')` di halaman publik. (d) Biarkan rute `/login` dan redirect APK ke `/app`. Kecil, satu giliran.
7. [~] **Langkah 7 (7a dikirim; sisa 7b = login + dashboard + kasir, 7c = halaman staf lain): perbaikan UI/UX (langkah terakhir sebelum hosting).** Modernkan halaman menu + pesan + lacak pelanggan, login, dashboard, kasir, dan halaman staf lain. Boleh dipecah 7a/7b/7c bila besar, tetap satu per giliran. Akhir Langkah 7: ikon/splash logo APK (butuh `node scripts/buat-apk.cjs` + `cd build_app && flutter install && cd ..`).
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

Tunggu Owner memasang `langkah7f.zip` (ekstrak, jalankan `php scripts/pasang-picker.php`, jalankan server, Ctrl+F5/tutup-buka APK; TIDAK perlu build APK) dan menilai: dropdown dan tanggal di semua halaman (Pengeluaran, Modal, Laba rugi, Laporan, Voucher, Kasir, Produk, Pengaturan, dll.) tampil bergaya aplikasi dan menyimpan nilai dengan benar. Bila Owner membalas "lanjut": kerjakan Langkah 7g (lihat usulan di atas) setelah meminta Owner mengemas ulang proyek bila perlu menyentuh berkas 7d/7e. Sisa lama: jendela keranjang Kasir (`pos-cart-panel`), jendela "Lainnya", dashboard vs `StaffNotices`. Akhir Langkah 7: ikon/splash APK (`node scripts/buat-apk.cjs`).
