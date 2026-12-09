# CHECKPOINT OVI CAFE POS
**Diperbarui:** 2026-12-09 (revisi 3) · Simpan di root proyek `C:\laragon\www\ovi-cafe-pos` (tempel juga ke Bagian 13 SPEC bila mau)

## Posisi nyata
- S0–S12b: selesai.
- **S12c (desain ulang UI): DIKONFIRMASI BAGUS oleh Owner (2026-12-09).** Tandai `[x]`.
- S12d: dibatalkan, tidak pernah dipasang.
- **Langkah 1 (scrollbar + tombol Kembali): TERPASANG dan terverifikasi.** File: `Icon.php`, `ovi.css` (v3), `layouts/app.blade.php`, `layouts/public.blade.php`, `auth/login.blade.php`.
- **Langkah 2 (logo): SIAP PASANG, belum diekstrak Owner.** `langkah2.zip` sudah dianalisis: dibuat dari kode yang sudah berisi Langkah 1 (aman ditimpa), isinya hanya logo:
  - `public/img/logo-hitam.png`, `logo-putih.png` (512×512, transparan), `icon-180.png`, `favicon-32.png`, `public/favicon.ico`
  - `layouts/app.blade.php` (logo di sidebar + bar atas HP), `layouts/public.blade.php` (header + footer), `auth/login.blade.php`, `public/home.blade.php` (hero), plus favicon dan apple-touch-icon.
  - Yang BELUM ada di Langkah 2: logo di struk (Langkah 3) dan ikon/splash APK (butuh build APK sekali).
- S7b cetak Bluetooth: belum diuji printer asli. S13 offline: belum. S14 hosting: belum.

## Daftar sisa permintaan Owner
1. [x] Sembunyikan scrollbar (Langkah 1)
2. [x] Tombol Kembali (Langkah 1)
3. [~] Logo: web/app/login/favicon siap (Langkah 2); struk dan ikon APK menyusul
4. [ ] Langkah 3: struk mirip contoh foto + logo hitam putih thermal
5. [ ] Langkah 4: alamat/HP kafe masuk Pengaturan (tampil di struk dan website)
6. [ ] Langkah 5: desain lebih modern + beranda website lengkap tentang kafe
7. [ ] Langkah 6: hosting AnymHost (S14); butuh nilai domain, versi PHP, apakah document root bisa ke `public`

## Data Owner
- Alamat: Kp. Mampelem, Ds. Matagara, Tigaraksa, Kab. Tangerang, Banten
- HP: 085691403881
- Logo: lingkaran tipis + "ovi cafe" serif huruf kecil, hitam putih (`logo_ovi_cafe.jpeg`)
- Contoh struk (`contoh_struk.jpeg`), urutan dari atas: logo, "Cetak Ulang", OVI CAFE, alamat 2 baris (Kp.Mampelem, Ds.Matagara / Tigaraksa, Kab.Tangerang, Banten), HP, jarak, "Waktu Penjualan | Kasir", "07 Des 2026 00:23 | Ovi Cafe", jarak, nomor pesanan + "1 Tamu", garis putus, "Item | Jumlah"
- Lingkungan: PHP 8.5.8, Windows + Laragon, terminal Cmder, branch master

## Catatan penting
- Pakai `&&`, jangan `;` di terminal Owner.
- `tar` di Cmder TIDAK bisa membuka ZIP asli. Ekstrak ZIP dari Claude dengan: `powershell -Command "Expand-Archive -Force ..\NAMA.zip ."` dari folder proyek (atau klik kanan > Extract All).
- `kirim-ke-claude.zip` dari perintah `tar -a -c` berformat tar (bukan ZIP asli); Claude bisa membukanya, tidak masalah.
- Cadangan sebelum tiap langkah: `git add -A && git commit -q -m "Sebelum langkah N" || echo lanjut`
- Setelah memasang: `php artisan view:clear`, lalu Ctrl+F5 di browser.
- Aplikasi HP (APK) tidak perlu dibangun ulang untuk Langkah 1–5; ikon/splash logo APK butuh `node scripts/buat-apk.cjs` sekali (digabung di akhir).

## Aturan kerja dari Owner
- JANGAN menulis kode sebelum memeriksa kode asli (minta ZIP terbaru).
- Setiap jawaban akhiri dengan "YANG HARUS ANDA LAKUKAN SEKARANG".
- Perbarui checkpoint tiap langkah. Kerjakan satu langkah per giliran. Pemula, tanpa pengujian formal.

## Perintah mengemas proyek (untuk dikirim ke Claude)
```
cd C:\laragon\www\ovi-cafe-pos && tar -a -c -f ..\kirim-ke-claude.zip --exclude=public/storage --exclude=*.sqlite app config database resources routes public mobile_src scripts MASTER_SPECIFICATION_OVI_CAFE_POS.md MASTER_PROMPT_OVI_CAFE_POS.md composer.json package.json CHECKPOINT_OVI_CAFE_POS.md
```

## NEXT EXACT STEP
Owner memasang `langkah2.zip` dan mengonfirmasi logo tampil di login, website, dan aplikasi staf. Setelah itu Langkah 3: struk mirip contoh (`orders/print.blade.php`, `EscPos.php`, logo hitam putih untuk thermal), dengan memeriksa kode aslinya dulu.
