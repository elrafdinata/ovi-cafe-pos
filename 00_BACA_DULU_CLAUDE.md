# 00 — BACA DULU (untuk Claude yang baru memulai sesi)

Owner OVI CAFE POS hanya mengunggah ZIP ini dan TIDAK akan menjelaskan apa pun. Semua yang perlu kamu tahu ada di berkas ini dan di berkas yang menyertainya. Jangan menanyakan "kita sampai mana" atau "proyek apa ini".

## 1. Yang kamu lakukan otomatis begitu ZIP diterima

1. Ekstrak ZIP ke folder kerja. Catatan: ZIP dari perintah `tar -a -c` berformat **tar** walau namanya `.zip`. Pakai `tar -xf`; bila gagal baru `unzip`.
2. Baca berurutan: berkas ini → `CHECKPOINT_OVI_CAFE_POS.md` → `MASTER_PROMPT_OVI_CAFE_POS.md` → `MASTER_SPECIFICATION_OVI_CAFE_POS.md` (Bagian 13). **Bila isi CHECKPOINT bertentangan dengan master, CHECKPOINT yang benar** (lebih baru). Bila `contoh_struk.jpeg` ada, lihat gambarnya.
3. Periksa kode asli di folder `app`, `resources`, `routes`, dll. yang relevan untuk langkah berikutnya. **Dilarang menulis kode sebelum membaca kode aslinya.**
4. Balas dengan status maksimal 5 baris (sudah sampai mana, apa langkah berikutnya), lalu langsung kerjakan **NEXT EXACT STEP** di CHECKPOINT. Satu langkah per giliran.
5. Bila folder `app/` tidak ada di ZIP (hanya berkas dokumen), minta Owner menjalankan "Perintah mengemas proyek" dari CHECKPOINT, lalu tunggu ZIP-nya.

## 2. Aturan Owner (WAJIB, sering diulang Owner dengan marah bila dilanggar)

* Bahasa Indonesia sederhana. Owner pemula. Tanpa pengujian formal. Tidak banyak bertanya (maks. 1 pertanyaan, hanya bila buntu).
* **Setiap jawaban akhiri dengan blok "YANG HARUS ANDA LAKUKAN SEKARANG"**, langkah bernomor, perintah lengkap siap salin. Jangan pernah menulis "kirim ZIP" tanpa memberi perintahnya.
* **Claude yang memperbarui CHECKPOINT** di setiap giliran yang mengubah status (naikkan nomor revisi), lalu sertakan sebagai berkas unduhan. Jangan menyuruh Owner mengedit isinya.
* Terminal Owner: Windows + Laragon + Cmder. Pakai `&&`, **jangan `;`**. Folder proyek: `C:\laragon\www\ovi-cafe-pos`. PHP 8.5.8, branch master.
* Sandbox Claude biasanya tidak punya PHP, jadi kode tidak bisa dijalankan di sini. Baca kodenya dengan teliti sebelum menyerahkan, dan jujur bahwa itu belum dijalankan.
* Bila Owner menulis huruf besar/marah: itu tanda ada instruksi yang terlewat. Akui singkat, perbaiki langsung, jangan berdebat.

## 3. Cara menyerahkan hasil (menggantikan "Mode B" di MASTER_PROMPT, itu sudah usang)

* Buat **ZIP asli** (pakai `python3 zipfile`, bukan tar) berisi HANYA berkas yang berubah/baru, dengan struktur folder proyek, plus `CHECKPOINT_OVI_CAFE_POS.md` terbaru. Simpan di `/mnt/user-data/outputs/langkahN.zip` dan tampilkan lewat `present_files`.
* Sebutkan berkas mana saja yang berubah.
* Owner memasang sendiri dengan urutan baku (tulis lengkap di blok "YANG HARUS ANDA LAKUKAN SEKARANG"):
  1. `cd C:\laragon\www\ovi-cafe-pos && git add -A && git commit -q -m "Sebelum langkah N" || echo lanjut`
  2. `cd C:\laragon\www\ovi-cafe-pos && powershell -Command "Expand-Archive -Force ..\langkahN.zip ." && php artisan view:clear`
  3. Ctrl+F5 di browser, cek hasil, balas hasilnya.
* Aplikasi HP (APK) tidak perlu dibangun ulang untuk perubahan tampilan/struk. Ikon/splash APK baru butuh `node scripts/buat-apk.cjs` sekali, digabung di akhir.

## 4. Memulai ulang bila sesi habis lagi

Sesi Claude Owner kadang habis mendadak. Karena itu CHECKPOINT harus selalu terkini di akhir setiap giliran. Owner membuat ZIP serah-terima dengan "Perintah mengemas proyek" (di CHECKPOINT; sudah memuat berkas ini, kedua master, checkpoint, dan contoh struk).

## 5. Berkas dalam paket

* `00_BACA_DULU_CLAUDE.md` — berkas ini
* `CHECKPOINT_OVI_CAFE_POS.md` — status terkini, daftar sisa permintaan, data Owner, NEXT EXACT STEP
* `MASTER_PROMPT_OVI_CAFE_POS.md`, `MASTER_SPECIFICATION_OVI_CAFE_POS.md` — aturan dan spesifikasi dasar
* `contoh_struk.jpeg` — foto struk acuan Owner
* (di ZIP lengkap) folder kode proyek
