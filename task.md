# Task: Pengerjaan HealTI (Laravel)

Acuan:
- `SKPL - Kelompok 5.pdf`
- `Revisi SKPL - Kelompok 5.md`
- Prototipe UI `medika/`

Stack: Laravel 13, PHP 8.3+, MariaDB 11, Blade + Tailwind CSS 4 (Vite), Docker Compose.

Cara pakai:
- Centang `[x]` jika task sudah selesai.
- Isi kolom **PIC** dengan nama anggota yang mengerjakan.
- Kerjakan per fase secara berurutan. Task di dalam satu fase boleh dikerjakan paralel, kecuali ada tanda *(butuh: …)*.

---

## Fase 0: Keputusan Sebelum Coding

Fase ini wajib selesai dulu karena menentukan struktur kode. Hasil keputusan: `docs/keputusan-fase-0.md`.

| No | Task | PIC | Status |
|---|---|---|---|
| 0.1 | Sepakati **matriks hak akses** final. Gunakan Bagian 1 di file revisi SKPL sebagai usulan. | | [x] |
| 0.2 | Pilih **kanal notifikasi**: dalam aplikasi + Email, atau dalam aplikasi + WhatsApp. Pilih juga nama penyedianya. | | [x] |
| 0.3 | Pilih **format ekspor laporan**: CSV saja, atau CSV + PDF. | | [x] |
| 0.4 | Sepakati **aturan bisnis**: batas warna FEFO (default 90 hari), kapan stok berkurang saat retur, dan siapa yang menyetujui retur. | | [x] |
| 0.5 | Gambar ulang **ERD** sesuai Bagian 2 file revisi SKPL. ERD ini menjadi acuan migration. | | [x] |
| 0.6 | Sepakati **konvensi kode**: bahasa nama tabel/kolom (Indonesia atau Inggris), alur Git (branch per fitur, lalu pull request ke `main`), dan format kode dengan `vendor/bin/pint`. | | [x] |

---

## Fase 1: Setup Proyek

| No | Task | PIC | Status |
|---|---|---|---|
| 1.1 | Inisialisasi Git dan repository GitHub. Pastikan `.env` tidak ikut ter-commit. | | [x] |
| 1.2 | Pastikan `docker compose up` berjalan dan `php artisan migrate` berhasil ke MariaDB. | | [x] |
| 1.3 | Tambahkan layanan **scheduler** (`php artisan schedule:work`) dan **queue** (`php artisan queue:work`) ke `compose.yaml`. | | [x] |
| 1.4 | Atur `.env.example`: `APP_NAME=HealTI`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Makassar` (sesuaikan zona apotek), serta konfigurasi DB, mail, dan token gateway. | | [x] |
| 1.5 | Buat layout Blade dasar: sidebar dan topbar mengikuti prototipe `medika`, komponen tombol/modal/alert, dan dark mode. Salin token warna dari prototipe ke Tailwind. | | [x] |
| 1.6 | Siapkan contoh test (Feature test) dan pastikan `composer test` berjalan. | | [x] |

---

## Fase 2: Database (Migration, Model, Seeder)

*(butuh: 0.5)*

| No | Task | PIC | Status |
|---|---|---|---|
| 2.1 | Ubah migration `users`: tambah kolom `role` (owner/apoteker/staff), `status` (menunggu/aktif/nonaktif), `no_wa`, dan `approved_by`. | | [x] |
| 2.2 | Buat migration dan model `kategori` dan `obat`. Obat punya SKU unik, stok minimum, harga jual, harga pokok, dan soft delete. | | [x] |
| 2.3 | Buat migration dan model `supplier`. | | [x] |
| 2.4 | Buat migration dan model `pembelian` dan `detail_pembelian`. | | [x] |
| 2.5 | Buat migration dan model `batch`: id_obat, id_supplier, id_pembelian, no_batch, tgl_masuk, tgl_kedaluwarsa, harga_beli, stok_awal, stok. Pasang unique (id_obat, no_batch) dan indeks pada `tgl_kedaluwarsa`. | | [x] |
| 2.6 | Buat migration dan model `transaksi` (no_transaksi, bayar, kembalian) dan `detail_transaksi` (id_batch, jumlah, harga, harga_pokok). | | [x] |
| 2.7 | Buat migration dan model `stock_opname` (header: area, status) dan `detail_stock_opname`. | | [x] |
| 2.8 | Buat migration dan model `retur`. | | [x] |
| 2.9 | Buat migration dan model `pengaturan_notifikasi` dan `notifikasi`. | | [x] |
| 2.10 | Definisikan relasi Eloquent di semua model, plus accessor `status_fefo` pada Batch (Aman/Segera/Kedaluwarsa, dihitung dari tanggal). | | [x] |
| 2.11 | Buat seeder: akun Owner pertama, contoh kategori, obat, supplier, dan batch (salin dari `medika/lib/data.ts`). Buat juga factory untuk testing. | | [x] |

---

## Fase 3: Autentikasi dan Hak Akses (UC01, UC02)

*(butuh: 0.1, 2.1)*

| No | Task | PIC | Status |
|---|---|---|---|
| 3.1 | Halaman **Beranda** (landing) dengan tombol Masuk dan Daftar. | | [x] |
| 3.2 | **Registrasi**. Peran dan status diisi di server (staff, menunggu), bukan dari form. | | [x] |
| 3.3 | **Login dan logout**: tolak akun berstatus menunggu/nonaktif dengan pesan yang jelas, batasi 5 percobaan per menit, dan regenerasi session setelah login. | | [x] |
| 3.4 | **Reset kata sandi** lewat email (bawaan Laravel), atau reset oleh Owner (sesuai keputusan tim). | | [x] |
| 3.5 | **Gate/Policy** sesuai matriks hak akses, middleware per grup route, dan menu sidebar yang tampil sesuai peran. | | [x] |
| 3.6 | Sembunyikan **HPP** untuk non-Owner di level query/view, bukan hanya disembunyikan dengan CSS. | | [x] |
| 3.7 | Halaman **Kelola Akun** (Owner): daftar akun, setujui/tolak, ubah peran, aktifkan/nonaktifkan, tambah akun. | | [x] |
| 3.8 | Test: registrasi selalu berstatus menunggu, akun menunggu tidak bisa login, dan setiap peran ditolak (403) di route yang tidak diizinkan. | | [x] |

---

## Fase 4: Master Data (UC04, UC07)

*(butuh: Fase 3)*

| No | Task | PIC | Status |
|---|---|---|---|
| 4.1 | CRUD **Kategori**, dengan pop-up tambah/ubah. Kategori yang masih dipakai obat tidak bisa dihapus. | | [x] |
| 4.2 | CRUD **Obat**: cari (nama/SKU), filter kategori/status, dan paginasi. Hapus berarti nonaktifkan (soft delete). | | [x] |
| 4.3 | Detail obat: daftar batch beserta indikator merah/kuning/hijau, diurutkan menurut FEFO. | | [x] |
| 4.4 | CRUD **Supplier**, dengan pop-up tambah. | | [x] |
| 4.5 | Halaman **Riwayat Restock** per supplier, dari data pembelian. | | [x] |
| 4.6 | Validasi form memakai Form Request di semua CRUD. | | [x] |

---

## Fase 5: Barang Masuk per Batch (UC05)

*(butuh: 4.2, 4.4)*

| No | Task | PIC | Status |
|---|---|---|---|
| 5.1 | Pop-up **Terima Barang Masuk**: pilih supplier, isi no faktur, lalu satu atau beberapa baris (obat, no batch, tgl kedaluwarsa, jumlah, harga beli). | | [x] |
| 5.2 | Simpan dalam satu `DB::transaction()`: header pembelian, detail pembelian, dan batch baru. HPP obat (`harga_pokok`) diperbarui dari harga beli batch terakhir, karena obat yang ditambah Apoteker masih ber-HPP 0. | | [x] |
| 5.3 | Validasi: tgl kedaluwarsa harus setelah hari ini, jumlah > 0, dan no batch tidak boleh duplikat untuk obat yang sama. | | [x] |
| 5.4 | Test: penerimaan barang menambah batch dan stok dengan benar. | | [x] |

---

## Fase 6: Kasir/Transaksi (UC06)

*(butuh: Fase 5)*. Ini modul paling kritis.

| No | Task | PIC | Status |
|---|---|---|---|
| 6.1 | Halaman **Kasir**: cari obat dengan nama/SKU, keranjang, ubah jumlah, total, input bayar, dan hitung kembalian. | | [x] |
| 6.2 | **Service FEFO**: alokasikan jumlah ke batch dengan kedaluwarsa terdekat, lewati batch kedaluwarsa, dan pecah ke beberapa batch bila stok satu batch kurang. | | [x] |
| 6.3 | **Blokir obat kedaluwarsa**: obat yang hanya punya batch kedaluwarsa ditolak, dengan pesan jelas dan tanpa opsi override. | | [x] |
| 6.4 | Simpan transaksi atomik: `DB::transaction()` + `lockForUpdate()` pada batch, stok tidak boleh negatif, dan nomor transaksi unik. | | [x] |
| 6.5 | Pop-up **Transaksi Berhasil** dan halaman **struk siap cetak** (58/80 mm, lewat `window.print()`). | | [x] |
| 6.6 | Test: FEFO memilih batch terdekat, item dipecah ke dua batch, batch kedaluwarsa ditolak, dan stok kurang ditolak. | | [x] |

---

## Fase 7: Stock Opname dan Retur (UC08)

*(butuh: Fase 5)*. Bisa dikerjakan paralel dengan Fase 6.

| No | Task | PIC | Status |
|---|---|---|---|
| 7.1 | Tab **Stock Opname**: pilih area, tampilkan batch, input stok fisik, dan hitung selisih otomatis. Alasan wajib diisi bila selisih tidak nol. | | [x] |
| 7.2 | Simpan sebagai **draf**, lalu pop-up **Simpan Adjustment** untuk finalisasi. Stok batch baru diperbarui saat final. | | [x] |
| 7.3 | Tab **Retur ke Supplier**: pilih batch (supplier terisi otomatis), isi jumlah dan alasan (Rusak/Kedaluwarsa). | | [x] |
| 7.4 | Alur status retur: Diproses, lalu Diterima atau Ditolak oleh Owner. Stok batch dikurangi saat retur disetujui Owner; bila ditolak stok tidak berubah (keputusan 0.4). | | [x] |
| 7.5 | Riwayat opname dan retur. | | [x] |
| 7.6 | Test: finalisasi opname mengubah stok, retur yang disetujui mengurangi stok, dan retur yang diajukan/ditolak tidak mengubah stok. | | [x] |

---

## Fase 8: Dashboard dan Laporan (UC03)

*(butuh: Fase 6)*

| No | Task | PIC | Status |
|---|---|---|---|
| 8.1 | **Dashboard per peran** (Owner, Apoteker, Staff), berisi kartu ringkasan: total obat, stok menipis, segera kedaluwarsa, sudah kedaluwarsa, dan penjualan hari ini. | | [x] |
| 8.2 | Grafik penjualan (harian/bulanan), memakai library chart ringan, misalnya Chart.js. | | [x] |
| 8.3 | Halaman **Laporan Penjualan** (khusus Owner): filter rentang tanggal/bulan, total penjualan, laba (dari harga_pokok), obat terlaris, dan daftar dead stock. | | [x] |
| 8.4 | Pop-up **Ekspor Laporan**: XLSX (`maatwebsite/excel`) dan PDF (`barryvdh/laravel-dompdf`), sesuai keputusan 0.3. | | [x] |
| 8.5 | Test: Apoteker dan Staff ditolak saat membuka laporan, dan angka laporan sesuai data transaksi. | | [x] |

---

## Fase 9: Notifikasi Kedaluwarsa (UC09, UC10)

*(butuh: 0.2, Fase 5)*

| No | Task | PIC | Status |
|---|---|---|---|
| 9.1 | Halaman **Pengaturan** (Owner, Apoteker): ambang hari, kanal, tujuan, jam pengiriman, dan aktif/nonaktif. | | [x] |
| 9.2 | Command `healti:cek-kedaluwarsa`: cari batch yang sisa harinya ≤ ambang dan stok > 0, lalu buat notifikasi tanpa duplikat per batch per hari. | | [x] |
| 9.3 | Daftarkan command di **Scheduler** (`routes/console.php`) sesuai jam di pengaturan. | | [x] |
| 9.4 | **Job antrean** untuk mengirim ke Email (Laravel Mail via Resend); WhatsApp ditunda, maksimal 3 percobaan. Simpan status kirim dan pesan galat. | | [x] |
| 9.5 | Halaman **Notifikasi** dalam aplikasi: daftar, tandai sudah dibaca, dan badge jumlah belum dibaca di topbar. | | [x] |
| 9.6 | Pop-up notifikasi di dashboard saat login, mengikuti `NotificationPopup` di prototipe. | | [x] |
| 9.7 | Test: command membuat notifikasi yang benar tanpa duplikat. Gunakan `Http::fake()` atau `Mail::fake()` untuk pengiriman. | | [x] |

---

## Fase 10: Kualitas dan Non-Fungsional

| No | Task | PIC | Status |
|---|---|---|---|
| 10.1 | Cek aksesibilitas (NF06): kontras ≥ 4.5:1, target sentuh ≥ 44 px, dan navigasi keyboard. Uji dengan Lighthouse. | | [ ] |
| 10.2 | Uji tampilan responsif di tablet dan resolusi 1366×768 (NF10). | | [ ] |
| 10.3 | Cek keamanan: tidak ada `{!! !!}` untuk input user, CSRF aktif di semua form, dan tidak ada query mentah dengan input user. | | [x] |
| 10.4 | Tambahkan indeks database pada kolom pencarian dan tanggal, lalu cek N+1 query dengan `with()` (NF09). | | [x] |
| 10.5 | Seeder data dummy ±500 transaksi untuk uji performa. | | [x] |
| 10.6 | Pastikan seluruh test lulus (`composer test`). | | [x] |

---

## Fase 11: Deployment ke VPS

| No | Task | PIC | Status |
|---|---|---|---|
| 11.1 | Siapkan VPS: Ubuntu, PHP-FPM 8.3+, Nginx, MariaDB 11, Composer, dan Node. _(Terpasang: Ubuntu 24.04 + Docker Compose di `/opt/healti`, MariaDB 11 di container, Caddy sebagai reverse proxy.)_ | | [x] |
| 11.2 | Arahkan domain `healti.daffalx.my.id` ke VPS dan pasang HTTPS dengan Let's Encrypt. Redirect HTTP ke HTTPS (NF02). _(Terpasang di `healti-vps.daffalx.my.id` lewat Caddy, HTTPS otomatis + redirect 308. `healti.daffalx.my.id` masih mengarah ke Vercel.)_ | | [x] |
| 11.3 | Siapkan `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`), lalu jalankan `migrate --force`, `npm run build`, dan `optimize`. | | [x] |
| 11.4 | Tambahkan cron `* * * * * php artisan schedule:run` dan jalankan Supervisor untuk `queue:work`. _(Diganti container `scheduler` (`schedule:work`) dan `queue` (`queue:work --tries=3`).)_ | | [x] |
| 11.5 | Jadwalkan backup database harian, disimpan 7 hari (NF13). | | [ ] |
| 11.6 | Uji akhir semua use case di server produksi bersama mitra apotek. | | [ ] |

---

## Fase 12: Dokumentasi

| No | Task | PIC | Status |
|---|---|---|---|
| 12.1 | Perbarui SKPL ke versi 1.1 sesuai file revisi, lalu sesuaikan ERD dan diagram dengan implementasi akhir. | | [ ] |
| 12.2 | Tulis `README.md`: cara instalasi lokal (Docker), akun default, dan cara menjalankan test. | | [ ] |
| 12.3 | Buat panduan pengguna singkat per peran (Owner, Apoteker, Staff). | | [ ] |

---

## Ringkasan Ketergantungan

```
Fase 0 ─► Fase 1 ─► Fase 2 ─► Fase 3 ─► Fase 4 ─► Fase 5 ─┬─► Fase 6 ─► Fase 8
                                                          ├─► Fase 7
                                                          └─► Fase 9
Fase 10 setelah fitur utama selesai ─► Fase 11 ─► Fase 12
```

Saran pembagian untuk 5 anggota setelah Fase 3 selesai:

| Anggota | Fase |
|---|---|
| A | Fase 4 + Fase 5 |
| B | Fase 6 (kasir dan FEFO) |
| C | Fase 7 (opname dan retur) |
| D | Fase 8 (dashboard dan laporan) |
| E | Fase 9 (notifikasi) + Fase 11 (deployment) |
