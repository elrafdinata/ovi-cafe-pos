# RANCANGAN: OVI CAFE POS ala POS Olsera

Dibuat: 2026-12-11 (CHECKPOINT revisi 48) · Status: **Tahap 9a dipasang Owner (rev 50); Tahap 9b sudah ditulis (rev 50, `langkah9b.zip`: tagihan sementara, bayar sebagian/campur, pisah bill per item), menunggu uji Owner di laptop. 9c dan seterusnya belum. Belum di-push.**

Dasar rancangan: (1) pemeriksaan kode APK/web yang ada di ZIP `kirim-ke-claude` (sudah memuat Langkah 8o), (2) riset halaman resmi dan listing aplikasi Olsera (lihat Bagian 3 untuk batas apa yang terbukti), (3) alur kerja kafe kecil dengan satu-dua kasir.

---

## 1. Ringkasan (baca ini dulu)

APK sekarang adalah **"kasir cepat"**: pilih menu, lalu bayar saat itu juga (atau "Simpan dulu, bayar nanti"). Setelah pesanan dibuat, isinya **tidak bisa ditambah**, bayarnya **harus sekali lunas**, dan Kasir tidak punya **denah meja**. Inilah selisih terbesar dari Olsera mode restoran, yang bekerja per **meja dan bill**: meja dibuka, pesanan ditambah berkali-kali, dikirim ke dapur per ronde, bill boleh dipisah, lalu dibayar di akhir.

Kabar baiknya: fondasi di database dan kode sudah mendukung sebagian besar. Tabel `payments` sudah boleh banyak baris per pesanan, `dining_tables` sudah punya status, stok dan KOT sudah ada. Jadi ini **pengembangan, bukan menulis ulang**. Usulan: 3 tahap inti (9a, 9b, 9c) dulu, sisanya menyusul sesuai kebutuhan.

Aturan keselamatan (permintaan Owner): kerja di cabang Git `fitur-olsera`, **tidak push ke `main`, tidak deploy**, uji di HP Owner lewat laptop. APK yang dipakai kafe tidak tersentuh.

---

## 2. Yang sudah ada di APK (hasil periksa kode)

Menu samping/bawah: Beranda, Kasir, Pesanan, Meja, Kas (shift), Produk, Stok, Laporan, Keuangan, Karyawan, Pengaturan. Izin per karyawan (16 izin) sudah ada.

| Area | Kondisi sekarang |
|---|---|
| **Kasir** (`pos/index`, `PosController`, `OrderService::createFromPos`) | Grid produk + kategori + cari. Varian dan topping (wajib/maks). Catatan per item. Keranjang jadi panel kanan di layar lebar, jendela di HP. Jenis layanan: Makan di tempat / Bawa pulang / Antar. Meja hanya **dropdown opsional**. Diskon manual (nominal/%) + voucher. Bayar: Tunai (uang diterima + kembalian + tombol uang pas), QRIS, Transfer; atau "Simpan dulu, bayar nanti". |
| **Setelah pesan** | Pesanan kasir langsung `CONFIRMED`, stok bahan langsung terpotong sesuai resep, meja jadi `OCCUPIED`. Muncul jendela "Pesanan dibuat" lalu ke halaman pesanan untuk cetak. |
| **Pesanan** | Tab Aktif (muat ulang senyap 10 dtk) / Per tanggal / Selesai / Dibatalkan, cari. Detail: ubah status (Dikonfirmasi → Diproses → Siap → Selesai), tandai lunas, batalkan (dengan alasan), riwayat status, cetak Struk dan KOT. |
| **Meja** | Daftar meja, status, QR meja, tambah/ubah/nonaktif. Pelanggan pesan lewat QR (masuk `PENDING`, kasir konfirmasi). |
| **Kas/Shift** | Buka shift (modal awal), kas masuk/keluar, tutup shift (hitung uang). **Shift tidak diwajibkan**: kasir bisa jualan tanpa shift terbuka. |
| **Stok & Pembelian** | Bahan, resep per produk, koreksi stok, supplier, pembelian, utang. |
| **Laporan & Keuangan** | Laporan penjualan (Excel/PDF), pengeluaran, modal/penarikan, laba rugi. |
| **Cetak** | Struk dan KOT lewat ESC/POS Bluetooth (jembatan Flutter `OviPrinter`). Satu printer terpilih di HP. |
| **Lain** | Voucher, audit log, backup, notifikasi lonceng, website pelanggan terintegrasi. |

### Celah yang ditemukan (penting untuk rancangan)

1. Pesanan **tidak bisa ditambah item** setelah dibuat (tidak ada rute/fungsi edit item). Kalau tamu nambah, kasir harus membuat pesanan baru, lalu struk dan bill jadi terpisah.
2. Pembayaran **hanya sekali lunas** (`orders.pay` dan `createFromPos`). Tidak ada bayar sebagian, DP, pisah bill, atau campur tunai + QRIS.
3. Tidak ada **denah meja di Kasir**. Kasir tidak bisa melihat meja mana terisi dan berapa tagihannya.
4. **KOT mencetak seluruh pesanan**, bukan hanya item baru. Belum ada pemisahan dapur dan bar.
5. Tidak ada **void per item** (hanya batal seluruh pesanan) dan tidak ada log siapa membatalkan item apa.
6. **Shift tidak wajib**, dan menutup shift tidak memeriksa bill yang masih terbuka.
7. Tidak ada tombol **menu Habis** (produk hanya aktif/nonaktif lewat halaman Produk).
8. Tidak ada data **pelanggan/member**; hanya nama dan HP di pesanan.
9. Struk bayar hanya setelah lunas; belum ada **bill sementara** ("tagihan") untuk ditunjukkan ke tamu sebelum bayar.

---

## 3. Referensi Olsera (apa yang terbukti, apa yang tidak)

Sumber yang berhasil dibaca: halaman resmi Olsera (coffee shop, restoran, beverages), halaman harga, listing App Store "Olsera Point of Sale V2", dan artikel pihak ketiga. **Panduan PDF resmi Olsera (2015) tidak bisa dibuka**, dan halaman pemasaran tidak menjelaskan langkah-demi-langkah layar kasir. Jadi bagian di bawah dipisah jujur antara "tertulis di sumber" dan "usulan saya".

### Tertulis di sumber (terkonfirmasi)

* **Manajemen meja**: denah/penomoran meja, order dan bill terpisah per meja; mode pelayan di perangkat portabel (halaman restoran + listing App Store: "arranges and reserves seats").
* **Pisah bill** ("membagi tagihan menjadi beberapa bill"), **bayar bertahap/sebagian**, DP, hutang, bayar ganda (dual payment), refund sebagian (listing App Store + artikel equiperp).
* **Pesanan ke dapur dan bar**: cetak ke printer dapur/bar terpisah, atau tampil di layar dapur/bar; catatan per menu (listing App Store + halaman restoran).
* **Label pesanan** untuk ditempel di gelas (halaman beverages/coffee).
* **Add-on dan catatan pesanan** dikirim ke dapur; **resep bahan baku** memotong stok per penjualan (halaman beverages).
* **Shift**: mode jam shift dengan laporan, penutupan penjualan; **shift tidak bisa ditutup selama masih ada pesanan tertunda**; daftar pesanan tertunda menampilkan tanggal dan jam; ringkasan penjualan di cetakan laporan shift (catatan versi App Store).
* **Pembatalan tidak lagi tercetak sebagai "pesanan baru"** di dapur (catatan versi App Store): artinya pembatalan punya cetakan sendiri.
* **Pelanggan, poin loyalitas, voucher, diskon member**; PIN otorisasi saat menukar poin; pelanggan bisa diatur wajib/opsional di kasir.
* **Pajak dan service charge**, harga termasuk pajak; QRIS terintegrasi; satu QR untuk semua pembayaran.
* **Pesan dari meja sendiri (Online Dine In)**: pelanggan memesan dari perangkatnya dan bayar lewat aplikasi kasir. Ini **sudah dimiliki OVI CAFE** lewat QR meja.
* **Barcode scanner**, **mode offline** (transaksi jalan tanpa internet lalu sinkron), kunci layar, log transaksi.
* Paket: Basic (maks. 3 perangkat) / Premium / Pro; fitur lengkap tidak semuanya di paket terendah. Artikel OttoDigital mengaku Olsera mungkin kurang pas untuk kebutuhan F&B khusus, tetapi itu dari pesaing (bias).

### Tidak terbukti dari sumber (jangan ditiru buta)

Tata letak layar, nama tombol persis, dan urutan langkah kasir Olsera **tidak tertulis** di sumber yang bisa dibaca. Saya **tidak mengarang**. Alur di Bagian 5 adalah **rancangan saya** yang mengikuti konsep Olsera (meja, open bill, ronde dapur, pisah bill, shift), disesuaikan dengan kode dan kebiasaan OVI CAFE. **Bila Owner ingin kemiripan tampilan persis, kirim screenshot layar Olsera lama** (kasir, daftar meja, bayar, tutup shift); saya sesuaikan Bagian 6.

---

## 4. Selisih: OVI sekarang vs Olsera, dan keputusan

| # | Fitur ala Olsera | OVI sekarang | Keputusan | Tahap |
|---|---|---|---|---|
| 1 | Denah meja di kasir + status warna | Dropdown meja | **Ya** | 9a |
| 2 | Open bill (tambah pesanan ke meja yang sama) | Tidak bisa | **Ya** | 9a |
| 3 | KOT per ronde (hanya item baru) | KOT = seluruh pesanan | **Ya** | 9a |
| 4 | Bill sementara (tagihan) sebelum bayar | Tidak ada | **Ya** | 9b |
| 5 | Pisah bill (per item / rata / nominal) | Tidak ada | **Ya** | 9b |
| 6 | Bayar sebagian, DP, campur tunai+QRIS | Tidak ada | **Ya** | 9b |
| 7 | Void item + alasan + izin | Hanya batal seluruh | **Ya** | 9c |
| 8 | Shift wajib, tutup shift cek bill terbuka | Tidak wajib | **Ya** | 9c |
| 9 | Dapur dan Bar terpisah (KOT per stasiun), label gelas | Satu KOT | Nanti, tergantung jumlah printer | 9d |
| 10 | Layar dapur (KDS) di tablet | Tidak ada | Opsional | 9d |
| 11 | Tombol Habis, favorit, grid kasir lebih cepat | Tidak ada | **Ya** (kecil) | 9e |
| 12 | Pelanggan/member + poin | Tidak ada | Opsional, setelah inti | 9f |
| 13 | Laporan per kasir, per kategori, void | Sebagian | Tambahan | 9g |
| 14 | Pindah meja, gabung bill | Tidak ada | Opsional (9a lanjutan) | 9a+ |
| 15 | Offline | Tidak ada | **Tidak sekarang** (rumit, risiko data ganda); S13 bila Owner minta | – |
| 16 | Barcode scanner, integrasi GrabFood, multi-outlet | Tidak ada | **Tidak** (tidak relevan satu kafe) | – |

---

## 5. Alur yang dirancang

### 5.1 Alur utama: makan di tempat (open bill)

```
BUKA SHIFT (wajib)  ──►  KASIR: layar DENAH MEJA
                              │
        ┌─────────────────────┼──────────────────────────┐
   Meja KOSONG (abu)    Meja TERISI (karamel)     Meja MENUNGGU BAYAR (hijau)
        │                     │                          │
   Tap → bill baru       Tap → buka bill meja       Tap → layar bayar
   (nama/jml tamu        (lihat item + total)
    opsional)                 │
        └──────────┬──────────┘
                   ▼
        PILIH MENU (grid kategori, varian, topping, catatan)
                   ▼
        [KIRIM KE DAPUR]  → item "ronde N" ditandai terkirim,
                            KOT hanya item BARU tercetak,
                            stok bahan terpotong,
                            meja = TERISI
                   ▼
        Tamu tambah pesanan?  ── ya ──► kembali ke PILIH MENU (ronde N+1)
                   │ tidak
                   ▼
        [TAGIHAN] cetak bill sementara (tanpa lunas)  → meja = MENUNGGU BAYAR
                   ▼
        [BAYAR]  ─ Bayar semua  ─ Pisah bill ─ Bayar sebagian/DP
                   │   (tunai / QRIS / transfer, boleh campur)
                   ▼
        LUNAS → cetak STRUK → bill ditutup (COMPLETED) → meja = KOSONG
```

Void: item yang sudah terkirim hanya bisa di-void oleh yang punya izin + wajib alasan; KOT "BATAL: <item>" tercetak ke dapur; tercatat di audit.

### 5.2 Bawa pulang / Antar (tetap cepat)

```
KASIR → (tanpa meja) → pilih menu → [BAYAR SEKARANG] → struk
                                   └ atau [SIMPAN] (bill terbuka, bayar nanti, tampil di daftar "Bill terbuka")
```
Alur lama yang sudah dipakai kasir tidak dihilangkan. Mode cepat ini tetap satu langkah.

### 5.3 Pesanan QR meja / website

* QR meja: pelanggan kirim pesanan → masuk `PENDING` → kasir **Konfirmasi** → item **digabung ke bill meja** itu bila sudah ada bill terbuka (sebagai ronde baru), jika tidak, jadi bill baru. KOT ronde itu tercetak saat konfirmasi.
* Website (antar/ambil): seperti sekarang (bill sendiri, tanpa meja).

### 5.4 Shift

```
BUKA SHIFT (modal awal) → [semua transaksi tercatat ke shift]
TUTUP SHIFT: ditolak bila masih ada BILL TERBUKA
             (daftar bill ditampilkan: bayar atau batalkan dulu)
             → hitung uang laci → selisih → cetak ringkasan shift
```
Kasir tanpa shift terbuka: tombol Kasir menampilkan "Buka shift dulu" (Owner boleh dikecualikan lewat pengaturan, usulan default: wajib).

### 5.5 Status meja dan bill (aturan sederhana)

| Kondisi | Meja | Bill (order) |
|---|---|---|
| Belum ada bill | Kosong | – |
| Ada bill, belum bayar | Terisi | CONFIRMED/PREPARING, UNPAID/PARTIAL |
| Tagihan dicetak | Menunggu bayar | sama, penanda `bill_printed_at` |
| Lunas | Kosong | COMPLETED, PAID |
| Dibatalkan | Kosong | CANCELLED (alasan wajib) |

---

## 6. Rancangan layar (kasir tablet/HP)

* **Kasir, layar 1 "Meja"**: kartu meja berwarna (Kosong / Terisi + total + lama duduk / Menunggu bayar), tombol "Bawa pulang / Antar" di atas, tab "Bill terbuka" (daftar semua bill yang belum lunas).
* **Kasir, layar 2 "Pesan"**: sama seperti sekarang (grid + keranjang), tetapi keranjang punya dua bagian: **Sudah dikirim** (abu, terkunci, ada tombol void bila berizin) dan **Baru** (bisa diubah). Tombol utama berubah: **Kirim ke dapur** (bukan "Bayar & simpan").
* **Layar 3 "Bayar"**: ringkasan bill, tombol **Pisah bill**, daftar pembayaran yang sudah masuk, sisa tagihan, metode (Tunai/QRIS/Transfer), tombol uang pas, kembalian. Tombol "Cetak tagihan".
* **Pisah bill**: pilih item mana ke bill 2 (centang per item, atau "bagi rata ke N orang", atau nominal). Tiap bagian dibayar sendiri dan mendapat struk sendiri.
* **Tombol Habis**: tekan lama pada kartu produk di kasir (untuk yang berizin produk) → produk tampil abu bertulisan "Habis" dan disembunyikan dari website. Aktif lagi dengan sentuhan yang sama.
* Gaya visual, warna, ikon, bilah bawah mengikuti desain yang sudah ada (tidak ditata ulang).

---

## 7. Perubahan data (semua *additive*, aman untuk data yang sudah ada)

Semua kolom baru `nullable`/ber-default, tidak menghapus apa pun, sehingga aplikasi lama tetap jalan bila migration terlanjur dijalankan.

* `order_items`: `round` (tinyint, default 1), `sent_at` (timestamp null), `voided_at`, `void_reason`, `voided_by`. Item yang di-void tidak dihitung ke total tetapi tetap tampil di riwayat/audit.
* `orders`: `guest_count` (null), `bill_printed_at` (null), `parent_order_id` (null, untuk pisah bill), `shift_id` (null; menautkan ke `cash_shifts`).
* `payments`: sudah banyak per pesanan. Tambah `shift_id` (null) dan `note` (null).
* `orders.payment_status`: tambah nilai `PARTIAL` (kolom string, tanpa perubahan skema). `Label::payment/paymentClass` ditambah.
* `products`: `is_sold_out` (boolean default false), `is_favorite` (boolean default false).
* (9d) `categories.station` (`KITCHEN`/`BAR`, null = dapur). (9f) tabel `customers` + `loyalty_points` bila diminta.
* Pengaturan baru di `settings` (tanpa migration, lewat seeder/halaman Pengaturan): `pos_mode` (`quick`/`table`), `shift_required` (1/0).

Bagian kode yang akan disentuh (rencana): `OrderService` (+`addItems`, `voidItem`, `splitBill`, `addPayment`), `OrderWorkflow` (aturan lunas sebagian, tutup bill), `PosController` (+rute bill/denah/bayar), `ShiftController`/`CashShiftService` (tolak tutup bila ada bill terbuka), `EscPos::kot` (hanya item satu ronde, mode batal), `pos/index.blade.php` (denah, kirim ke dapur, bayar), `orders/show.blade.php`, `routes/web.php`. Perlu diingat catatan lama: rute unduhan didaftarkan di `AppServiceProvider::boot`, bukan `routes/web.php`.

---

## 8. Tahapan pengerjaan (satu per giliran, sesuai aturan Owner)

| Tahap | Isi | Migration | Build ulang APK? | Risiko |
|---|---|---|---|---|
| **9a** | Denah meja di Kasir, buka bill meja, **tambah item ke bill**, kirim ke dapur per ronde, KOT hanya item baru, daftar Bill terbuka | Ya (kolom `order_items`, `orders`) | Tidak (web) | Sedang: inti perubahan alur |
| **9b** | Tagihan sementara, bayar sebagian/campur, **pisah bill**, struk per bagian | Ya (`payments.shift_id`, `parent_order_id`) | Tidak | Sedang: aturan uang harus teliti |
| **9c** | Void item + izin + alasan + KOT batal, **shift wajib**, tutup shift cek bill terbuka | Ya (kolom void) | Tidak | Rendah |
| 9d | Dapur/Bar terpisah, label gelas, layar dapur | Ya (`station`) | **Mungkin** (bila >1 printer: ubah jembatan Bluetooth) | Tinggi bila pakai >1 printer |
| 9e | Tombol Habis, favorit, grid kasir | Ya (2 kolom) | Tidak | Rendah |
| 9f | Pelanggan/member + poin | Ya (tabel baru) | Tidak | Sedang |
| 9g | Laporan per kasir/kategori/void | Tidak | Tidak | Rendah |

Rekomendasi: kerjakan **9a, 9b, 9c** (inti Olsera), uji di HP Owner di kafe saat jam sepi, baru putuskan 9d–9g.

Setiap tahap: ZIP `langkah9X.zip` (berkas berubah + `serah-terima/`), blok "YANG HARUS ANDA LAKUKAN SEKARANG", jujur bahwa Blade/PHP belum dijalankan di Laravel asli bila sandbox tanpa Laravel.

---

## 9. Cara menjaga APK yang sedang dipakai kafe

1. **Cabang Git**: `git checkout -b fitur-olsera` dari `main`. `main` = persis yang ada di server. **Tidak `git push` ke `main`, tidak `git pull` di server.** (Cabang boleh di-push ke GitHub bila Owner mau cadangan, bukan `main`.)
2. **Uji di laptop dengan database lokal**, bukan database kafe. Di HP Owner: Ubah alamat server → `http://IP-LAPTOP:8000` (alamat lokal masih diizinkan oleh APK 7z; alamat publik `http://` ditolak). Setelah selesai uji: "Pakai alamat bawaan (ovicafe.biz.id)" untuk kembali ke situs kafe. Tablet kafe tidak diubah.
3. **Migration hanya additive**; sebelum deploy ke server: backup database (menu Backup) + `git tag sebelum-olsera`.
4. **Deploy nanti** (hanya setelah Owner bilang siap), di luar jam ramai: `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`. Pengaturan `pos_mode` bawaan **`quick`** (alur lama) sehingga kasir tidak kaget; beralih ke `table` kapan Owner mau (bisa dikembalikan).
5. Tidak ada bagian APK (`mobile_src`) yang diubah di 9a–9c, jadi **APK di kafe tetap sama**; hanya tampilan web yang berubah saat deploy.

---

## 10. Keputusan yang saya ambil sendiri (Owner boleh koreksi)

1. Prioritas inti = 9a, 9b, 9c; sisanya menyusul.
2. Mode lama (bayar langsung) **tetap ada**; mode meja ditambahkan, dengan pengaturan untuk memilih bawaan.
3. Shift **wajib** untuk transaksi (bisa dimatikan di Pengaturan).
4. Offline, barcode, GrabFood, multi-outlet **tidak dikerjakan**.
5. Dapur/Bar terpisah ditunda sampai Owner memberi tahu jumlah printer (saat ini satu printer di HP; Owner belum punya printer lain menurut catatan lama).
6. Tampilan visual tetap gaya OVI yang sudah disetujui, bukan menyalin warna/logo Olsera.

Satu hal yang akan menentukan hasil tampilan: **screenshot layar Olsera lama** (kasir, meja, bayar, tutup shift). Tidak wajib; tanpa itu 9a memakai rancangan di Bagian 6.

---

## Sumber

* Olsera, halaman coffee shop: https://olsera.com/en/pos/coffee-shop
* Olsera, halaman restoran: https://olsera.com/en/pos/restoran
* Olsera, halaman beverages: https://olsera.com/en/pos/beverages
* Olsera, harga paket: https://www.olsera.com/en/pricing
* Olsera Point of Sale V2 (App Store): https://apps.apple.com/sg/app/olsera-point-of-sale-v2/id1172633730
* Artikel pihak ketiga: https://www.equiperp.com/blog/olsera-pos/ dan https://ottodigital.id/artikel/olsera-pos/ (OttoDigital menjual pesaing)
