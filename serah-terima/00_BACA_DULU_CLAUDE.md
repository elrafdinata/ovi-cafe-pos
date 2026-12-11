# 00 — BACA DULU (untuk Claude yang baru memulai sesi)

Owner OVI CAFE POS hanya mengunggah ZIP ini dan TIDAK akan menjelaskan apa pun. Semua yang perlu kamu tahu ada di folder `serah-terima/` (berkas ini dan yang menyertainya). Jangan menanyakan "kita sampai mana" atau "proyek apa ini".

Folder serah-terima ada di proyek Owner: `C:\laragon\www\ovi-cafe-pos\serah-terima\`.

## 1. Yang kamu lakukan otomatis begitu ZIP diterima

1. Ekstrak ZIP ke folder kerja (`unzip -oq`; bila gagal coba `tar -xf`, karena ZIP dari `tar -a -c` kadang berformat tar).
2. Baca berurutan, semuanya di folder `serah-terima/`: berkas ini → `CHECKPOINT_OVI_CAFE_POS.md` → `MASTER_PROMPT_OVI_CAFE_POS.md` → `MASTER_SPECIFICATION_OVI_CAFE_POS.md` (terutama Bagian 10 dan 13). **Bila isi CHECKPOINT bertentangan dengan master, CHECKPOINT yang benar** (lebih baru). Lihat `contoh_struk.jpeg` bila relevan.
3. Periksa kode asli di folder `app`, `resources`, `routes`, dll. yang relevan untuk langkah berikutnya. **Dilarang menulis kode sebelum membaca kode aslinya.**
4. Balas dengan status maksimal 5 baris (sudah sampai mana, apa langkah berikutnya), lalu kerjakan **NEXT EXACT STEP** di CHECKPOINT. **Satu langkah per giliran, jangan sekaligus.** Bila Owner menulis "jangan lanjut dulu", jangan mengerjakan langkah berikutnya.
5. Bila folder `app/` tidak ada di ZIP, minta Owner menjalankan "Perintah mengemas proyek" dari CHECKPOINT, lalu tunggu ZIP-nya.

## 2. Aturan Owner (WAJIB, sering diulang Owner dengan marah bila dilanggar)

* Bahasa Indonesia sederhana. Owner pemula. Tanpa pengujian formal. Tidak banyak bertanya (maks. 1 pertanyaan, hanya bila buntu).
* Arahan harus **benar dan detail**: sebut folder, perintah lengkap siap salin, apa yang harus terlihat, dan apa yang dilakukan bila gagal. Jangan pernah menulis "kirim ZIP" tanpa memberi perintahnya.
* **Setiap jawaban akhiri dengan blok "YANG HARUS ANDA LAKUKAN SEKARANG"**, langkah bernomor.
* **ATURAN BARU (rev 64, perintah Owner): JANGAN memberi perintah/kode untuk mengekstrak ZIP kiriman Claude.** Cukup tulis ke folder mana ZIP diekstrak (`C:\\laragon\\www\\ovi-cafe-pos`, timpa berkas yang sama). Ini menggantikan perintah `Expand-Archive` di Bagian 3 butir 2; perintah lain (migrate, buat-css, serve, git, build APK) tetap ditulis lengkap.
* **JANGAN `git push` / deploy ke server** sampai Owner sendiri bilang siap (APK sedang dipakai di kafe).
* **JANGAN menyuruh Owner memindahkan ZIP unduhan ke folder `www`.** Beri perintah yang mengekstrak ZIP langsung dari folder Downloads (lihat Bagian 3).
* **Claude yang memperbarui folder `serah-terima/`** (terutama CHECKPOINT, naikkan nomor revisi) di SETIAP giliran yang mengubah apa pun. Folder itu ikut di dalam ZIP update yang sama (BUKAN ZIP terpisah). Jangan menyuruh Owner mengedit isinya.
* Terminal Owner: Windows + Laragon + Cmder (cmd). Pakai `&&`, **jangan `;`**. Folder proyek: `C:\laragon\www\ovi-cafe-pos`. PHP 8.5.8, branch master.
* Sandbox Claude biasanya tidak punya PHP, jadi kode tidak bisa dijalankan di sini. Baca kodenya dengan teliti sebelum menyerahkan, dan jujur bahwa itu belum dijalankan.
* Bila Owner menulis huruf besar/marah: itu tanda ada instruksi yang terlewat. Akui singkat, perbaiki langsung, jangan berdebat.
* Rancangan dan tujuan proyek (website vs APK, urutan langkah) ada di CHECKPOINT bagian "Rancangan dan tujuan". Patuhi.

## 3. Cara menyerahkan hasil

**Satu ZIP asli per langkah** (pakai `python3 zipfile`, bukan tar), berisi: (a) HANYA berkas kode yang berubah/baru dengan struktur folder proyek, dan (b) folder `serah-terima/` terbaru (semua 5 berkas). Simpan di `/mnt/user-data/outputs/langkahN.zip` dan tampilkan lewat `present_files`. Sebut berkas kode mana saja yang berubah.

Owner memasang dengan urutan baku (tulis lengkap di blok "YANG HARUS ANDA LAKUKAN SEKARANG"). ZIP hasil unduhan ada di folder Downloads Owner; ekstrak langsung dari sana:

1. Cadangan: `cd C:\laragon\www\ovi-cafe-pos && git add -A && git commit -q -m "Sebelum langkah N" || echo lanjut`
2. Ekstrak: `cd C:\laragon\www\ovi-cafe-pos && powershell -Command "Expand-Archive -Force '%USERPROFILE%\Downloads\langkahN.zip' ."` (bila nama berkas unduhan berbeda, mis. `langkahN (1).zip`, sesuaikan; bila gagal: klik kanan ZIP > Extract All, tujuan `C:\laragon\www\ovi-cafe-pos`).
3. Melihat hasil di browser laptop (terminal Laragon/Cmder; biarkan terminal ini TERBUKA selama server jalan, tekan Ctrl+C untuk berhenti; buka terminal kedua untuk perintah lain):
   `cd C:\laragon\www\ovi-cafe-pos && node scripts/buat-css.cjs && php scripts/pasang-picker.php && php artisan migrate && php artisan optimize:clear && git add . && git commit -q -m "Langkah N: <judul>" || echo lanjut && php artisan serve --host=0.0.0.0 --port=8000`
   (Sejak Langkah 7g: `node scripts/buat-css.cjs` membuat CSS statis `public/css/tw.css` dan WAJIB dijalankan setiap ada perubahan tampilan `.blade.php`; `php scripts/pasang-picker.php` memasang skrip/CSS tambahan ke layout dan aman diulang, harus menulis TERPASANG atau SUDAH. Keduanya tidak pernah menggagalkan rantai perintah.)
   (`php artisan migrate` hanya bila ada migration baru.) Buka `http://127.0.0.1:8000`, lalu Ctrl+F5.
4. Melihat hasil di HP (HP dan laptop di Wi-Fi yang sama): cari IP laptop dengan `ipconfig | findstr IPv4`. Alamat server di aplikasi = `http://IP-LAPTOP:8000` (lihat catatan IP di CHECKPOINT). Perubahan Laravel/tampilan langsung terlihat di APK tanpa build ulang (tutup lalu buka aplikasi).
5. **Hanya bila `mobile_src/` atau ikon/splash APK berubah**, APK harus diperbarui dulu (HP terhubung kabel USB, USB debugging aktif): `cd C:\laragon\www\ovi-cafe-pos && node scripts/buat-apk.cjs && cd build_app && flutter install && cd ..` Tulis jelas kapan langkah ini perlu dan kapan tidak.

Bila Owner menempelkan error, perbaiki langsung dengan ZIP baru yang sama formatnya.

## 4. Memulai ulang bila sesi habis

Sesi Claude Owner kadang habis mendadak. Karena itu `serah-terima/CHECKPOINT_OVI_CAFE_POS.md` harus selalu terkini di akhir setiap giliran. Owner membuat ZIP serah-terima dengan "Perintah mengemas proyek" (di CHECKPOINT) dan mengunggahnya ke Claude baru tanpa penjelasan.

## 5. Berkas dalam folder serah-terima

* `00_BACA_DULU_CLAUDE.md` — berkas ini
* `CHECKPOINT_OVI_CAFE_POS.md` — status terkini, rancangan dan tujuan, daftar langkah, data Owner, NEXT EXACT STEP
* `MASTER_PROMPT_OVI_CAFE_POS.md`, `MASTER_SPECIFICATION_OVI_CAFE_POS.md` — aturan dan spesifikasi dasar ("Mode B" di MASTER_PROMPT sudah usang; pakai Bagian 3 di atas)
* `contoh_struk.jpeg` — foto struk acuan Owner
