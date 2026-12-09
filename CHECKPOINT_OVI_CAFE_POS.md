# CHECKPOINT OVI CAFE POS

Diperbarui: 2026-12-09 (revisi 4) · Simpan di root proyek `C:\laragon\www\ovi-cafe-pos` (tempel juga ke Bagian 13 SPEC bila mau)

**ATURAN PEMELIHARAAN FILE INI:** file ini SELALU diperbarui oleh Claude pada setiap giliran yang mengubah status, lalu disertakan sebagai file unduhan. Owner tidak perlu mengedit isinya. Owner cukup menimpa file lama dengan yang baru (atau ikut terekstrak dari ZIP update).

## Posisi nyata

* S0–S12b: selesai.
* S12c (desain ulang UI): selesai, dikonfirmasi Owner (2026-12-09).
* S12d: dibatalkan, tidak pernah dipasang.
* Langkah 1 (scrollbar + tombol Kembali): terpasang dan terverifikasi.
* Langkah 2 (logo): TERPASANG dan DIKONFIRMASI Owner (2026-12-09). Logo tampil di login, website, dan aplikasi staf; favicon ikut berganti. Sudah di-commit ("Langkah 2 selesai").
  * File: `public/img/logo-hitam.png`, `logo-putih.png` (512×512, transparan), `icon-180.png`, `favicon-32.png`, `public/favicon.ico`, layout `app`, layout `public`, `auth/login`, `public/home`.
  * Belum ada: logo di struk (Langkah 3) dan ikon/splash APK (butuh build APK sekali).
* Langkah 3 (struk): BELUM DIKERJAKAN. Belum ada kode yang ditulis. Claude wajib memeriksa kode asli dulu (butuh ZIP terbaru dari Owner).
* S7b cetak Bluetooth: belum diuji printer asli. S13 offline: belum. S14 hosting: belum.
* Sesi Claude Owner sempat habis; kembali setelah 10 Des 2026 03:20.

## Daftar sisa permintaan Owner

1. [x] Sembunyikan scrollbar (Langkah 1)
2. [x] Tombol Kembali (Langkah 1)
3. [x] Logo web/app/login/favicon (Langkah 2). Logo di struk dan ikon APK menyusul di Langkah 3 dan build APK
4. [ ] Langkah 3: struk mirip contoh foto + logo hitam putih thermal
5. [ ] Langkah 4: alamat/HP kafe masuk Pengaturan (tampil di struk dan website)
6. [ ] Langkah 5: desain lebih modern + beranda website lengkap tentang kafe
7. [ ] Langkah 6: hosting AnymHost (S14); butuh nilai domain, versi PHP, apakah document root bisa ke `public`

## Data Owner

* Alamat: Kp. Mampelem, Ds. Matagara, Tigaraksa, Kab. Tangerang, Banten
* HP: 085691403881
* Logo: lingkaran tipis + "ovi cafe" serif huruf kecil, hitam putih (`logo_ovi_cafe.jpeg`)
* Contoh struk (`contoh_struk.jpeg`), urutan dari atas: logo, "Cetak Ulang", OVI CAFE, alamat 2 baris (Kp.Mampelem, Ds.Matagara / Tigaraksa, Kab.Tangerang, Banten), HP, jarak, "Waktu Penjualan | Kasir", "07 Des 2026 00:23 | Ovi Cafe", jarak, nomor pesanan + "1 Tamu", garis putus, "Item | Jumlah"
* Pertanyaan terbuka Langkah 3: apakah "Cetak Ulang" hanya muncul saat cetak ulang, atau di setiap struk (dugaan: hanya cetak ulang; dipastikan dari kode asli)
* Lingkungan: PHP 8.5.8, Windows + Laragon, terminal Cmder, branch master

## Catatan penting

* Pakai `&&`, jangan `;` di terminal Owner.
* `tar` di Cmder TIDAK bisa membuka ZIP asli. Owner mengekstrak ZIP dari Claude sendiri ke folder proyek, dengan: `powershell -Command "Expand-Archive -Force ..\NAMA.zip ."` dari folder proyek (atau klik kanan > Extract All).
* Claude selalu menyebut file mana saja yang berubah di setiap ZIP update, dan menyertakan checkpoint terbaru.
* `kirim-ke-claude.zip` dari perintah `tar -a -c` berformat tar (bukan ZIP asli); Claude bisa membukanya, tidak masalah.
* Cadangan sebelum tiap langkah: `git add -A && git commit -q -m "Sebelum langkah N" || echo lanjut`
* Setelah memasang: `php artisan view:clear`, lalu Ctrl+F5 di browser.
* Aplikasi HP (APK) tidak perlu dibangun ulang untuk Langkah 1–5; ikon/splash logo APK butuh `node scripts/buat-apk.cjs` sekali (digabung di akhir).

## Aturan kerja dari Owner

* JANGAN menulis kode sebelum memeriksa kode asli (minta ZIP terbaru).
* Setiap jawaban akhiri dengan "YANG HARUS ANDA LAKUKAN SEKARANG".
* Claude yang memperbarui checkpoint ini tiap langkah. Kerjakan satu langkah per giliran. Pemula, tanpa pengujian formal.
* Claude selalu memberi perintah lengkap untuk setiap tindakan yang diminta dari Owner (tidak boleh hanya menyebut "kirim ZIP" tanpa perintahnya).

## Perintah mengemas proyek (untuk dikirim ke Claude)

```
cd C:\laragon\www\ovi-cafe-pos && tar -a -c -f ..\kirim-ke-claude.zip --exclude=public/storage --exclude=*.sqlite app config database resources routes public mobile_src scripts MASTER_SPECIFICATION_OVI_CAFE_POS.md MASTER_PROMPT_OVI_CAFE_POS.md composer.json package.json CHECKPOINT_OVI_CAFE_POS.md
```

Hasilnya: `C:\laragon\www\kirim-ke-claude.zip`. Folder `public` (termasuk `public/img`) ikut terbawa.

## NEXT EXACT STEP

Setelah sesi Claude kembali (10 Des 2026, 03:20): Owner menjalankan perintah mengemas di atas, mengirim `kirim-ke-claude.zip` ke Claude, dan menulis "lanjut Langkah 3". Claude memeriksa `orders/print.blade.php`, `EscPos.php`, dan kode struk lain, lalu membuat struk mirip contoh foto + logo hitam putih untuk thermal.
