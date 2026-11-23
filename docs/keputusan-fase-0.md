# Keputusan Fase 0

Tanggal: 2026-11-23. Dokumen ini menjadi acuan Fase 1 dan seterusnya.

## 0.1 Matriks Hak Akses

File revisi SKPL tidak ada di repo, jadi matriks ini disusun dari `task.md`. Baris bertanda *(usulan)* perlu dicek ulang ke SKPL.

| Fitur | Owner | Apoteker | Staff |
|---|---|---|---|
| Dashboard (isi sesuai peran) | ✓ | ✓ | ✓ |
| Kasir / transaksi | ✓ | ✓ | ✓ |
| Kategori & Obat | CRUD | CRUD *(usulan)* | Lihat *(usulan)* |
| Supplier & riwayat restock | CRUD | CRUD *(usulan)* | Lihat *(usulan)* |
| Barang masuk | ✓ | ✓ | ✓ *(usulan)* |
| Stock opname: input draf | ✓ | ✓ | ✓ *(usulan)* |
| Stock opname: finalisasi | ✓ | ✓ *(usulan)* | ✗ |
| Retur: ajukan | ✓ | ✓ *(usulan)* | ✗ *(usulan)* |
| Retur: setujui / tolak | ✓ | ✗ | ✗ |
| Laporan penjualan & ekspor | ✓ | ✗ | ✗ |
| Lihat HPP / harga pokok / laba | ✓ | ✗ | ✗ |
| Pengaturan notifikasi | ✓ | ✓ | ✗ |
| Notifikasi dalam aplikasi | ✓ | ✓ | ✓ |
| Kelola akun | ✓ | ✗ | ✗ |

## 0.2 Kanal Notifikasi

- Dalam aplikasi + **Email**, dikirim lewat **Resend** (transport `resend` bawaan Laravel Mail, paket `resend/resend-php`).
- WhatsApp ditunda sampai gateway siap. Kolom `kanal` tetap dibuat agar WhatsApp bisa ditambah tanpa ubah skema.

## 0.3 Format Ekspor Laporan

- **XLSX** dan **PDF**. CSV tidak dipakai.
- Paket: `maatwebsite/excel` (XLSX) dan `barryvdh/laravel-dompdf` (PDF).

## 0.4 Aturan Bisnis

- Batas warna FEFO: **Kedaluwarsa** jika tanggal sudah lewat, **Segera** jika sisa ≤ 90 hari (default, bisa diubah di pengaturan), selain itu **Aman**.
- Retur disetujui oleh **Owner**.
- Stok batch **berkurang saat retur disetujui Owner**. Saat diajukan (status Diproses) dan bila ditolak, stok tidak berubah.
- Saat retur diajukan, jumlah retur divalidasi ≤ stok batch, dan dicek lagi saat disetujui (stok bisa sudah terjual).

## 0.5 ERD

Acuan: `ERD.png`. Fase 2 menambah kolom/tabel yang belum ada di gambar:

- `detail_pembelian`; `pembelian.no_faktur`.
- `batch`: `id_supplier`, `id_pembelian`, `harga_beli`, `stok_awal`.
- `transaksi`: `no_transaksi`, `bayar`, `kembalian`; `detail_transaksi.harga_pokok`.
- `stock_opname` dipecah jadi header (`area`, `status`) dan `detail_stock_opname`.
- `pengguna`: `no_wa`, `approved_by`. `obat`: `stok_minimum`, soft delete.
- `retur`: `id_pengguna` (pengaju), `disetujui_oleh`.

## 0.6 Konvensi Kode

- **Nama tabel dan kolom dalam Bahasa Indonesia**, mengikuti ERD: `pengguna`, `obat`, `kategori`, `batch`, `supplier`, `pembelian`, `detail_pembelian`, `transaksi`, `detail_transaksi`, `stock_opname`, `detail_stock_opname`, `retur`, `pengaturan_notifikasi`, `notifikasi`. Model Eloquent memakai `protected $table` dan `$primaryKey` (`id_obat`, dst.).
- Tabel bawaan framework (`cache`, `jobs`, `sessions`, `migrations`, `password_reset_tokens`) tetap memakai nama bawaan.
- **Autentikasi memakai JWT** (paket `php-open-source-saver/jwt-auth`), token disimpan di cookie `HttpOnly` + `Secure` + `SameSite=Lax` karena tampilan memakai Blade.
  - Password **tetap di-hash dengan bcrypt** (bawaan Laravel). JWT menggantikan *session*, bukan hashing password.
- **Alur Git**: setiap fitur selesai langsung di-commit, dengan pesan yang menjelaskan fitur. Commit tidak boleh berisi watermark/atribusi AI.
- Format kode dengan `vendor/bin/pint` sebelum commit.
