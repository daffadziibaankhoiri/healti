# Keamanan Aplikasi HealTI

Tanggal: 2026-11-28. Dokumen ini mencatat mekanisme keamanan yang **sudah ada di kode**, beserta file tempatnya, dan celah yang masih terbuka. Setiap klaim di bawah bisa dicek di file yang disebut.

## Ringkasan

| Area | Mekanisme | File utama |
|---|---|---|
| Autentikasi | JWT di cookie `HttpOnly` + `SameSite=Lax`, session diregenerasi saat login | `app/Http/Controllers/AuthController.php`, `config/auth.php` |
| Password | Hash bcrypt (cast `hashed`), minimal 8 karakter + konfirmasi | `app/Models/User.php`, `app/Http/Requests/RegisterRequest.php` |
| Brute force | Login dibatasi 5 percobaan per menit per email + IP | `app/Providers/AppServiceProvider.php` |
| Hak akses | Matriks peran → Gate → middleware `can:` di setiap route | `app/Enums/Peran.php`, `routes/web.php` |
| Status akun | Akun menunggu/nonaktif tidak bisa login dan langsung dikeluarkan | `app/Http/Middleware/PastikanAkunAktif.php` |
| Data sensitif | HPP tidak di-SELECT untuk non-Owner | `app/Models/Obat.php` (scope `untukPengguna`) |
| CSRF | Token CSRF Laravel di semua form POST/PATCH/DELETE | semua view dengan `@csrf` |
| XSS | Output Blade selalu di-escape `{{ }}` | `resources/views/**` |
| SQL injection | Query builder Eloquent dengan binding; raw SQL hanya literal | `app/Http/Controllers/*` |
| Mass assignment | Kolom peran/status/persetujuan tidak `fillable` | `app/Models/User.php`, `app/Models/Retur.php` |
| Integritas stok | `DB::transaction()` + `lockForUpdate()` | `KasirController`, `ReturController`, `StockOpnameController` |
| Deployment | Port app hanya `127.0.0.1`, port DB tidak dibuka, `.env` tidak di-commit | `compose.prod.yaml`, `.gitignore` |

## 1. Autentikasi

- **JWT** (paket `php-open-source-saver/jwt-auth`), guard `web` memakai driver `jwt` (`config/auth.php`). Algoritma HS256 dengan secret dari `JWT_SECRET` (diisi lewat `php artisan jwt:secret`, tidak ada di repo).
- **Cookie token** dibuat di `AuthController::cookieToken()`:
  - `HttpOnly`: token tidak bisa dibaca JavaScript, jadi tidak bisa dicuri lewat XSS.
  - `SameSite=Lax`: cookie tidak ikut terkirim pada request POST dari situs lain.
  - `Secure` mengikuti `SESSION_SECURE_COOKIE` (lihat bagian Celah).
  - Isi cookie dienkripsi oleh middleware `EncryptCookies` bawaan Laravel (tidak ada pengecualian di `bootstrap/app.php`).
- **Masa berlaku token** `JWT_TTL=480` menit (satu shift kerja), `.env.example`.
- **Session diregenerasi** setelah login (`$request->session()->regenerate()`) untuk mencegah *session fixation*.
- **Logout** memanggil `Auth::logout()`, yang memasukkan token ke **blacklist** JWT (`JWTGuard::logout()` → `invalidate()`), lalu meng-invalidate session, membuat ulang token CSRF, dan menghapus cookie.
- **Pesan gagal login seragam**: "Email atau password salah", tanpa membedakan email tidak terdaftar dan password salah.

## 2. Password

- Disimpan sebagai **hash bcrypt** lewat cast `'password' => 'hashed'` di `User`; `BCRYPT_ROUNDS=12`.
- Diverifikasi dengan `Hash::check()` (perbandingan aman terhadap *timing attack*).
- Aturan: wajib, minimal 8 karakter, dan harus dikonfirmasi. Berlaku saat registrasi, tambah akun oleh Owner, dan reset password oleh Owner.
- Kolom `password` dan `remember_token` disembunyikan dari serialisasi (`#[Hidden]` di `User`).

## 3. Pembatasan percobaan login

- `RateLimiter::for('login')` di `AppServiceProvider` membatasi **5 percobaan per menit**, dengan kunci email + IP. Dipasang lewat `throttle:login` di route `POST /login`.

## 4. Otorisasi (hak akses per peran)

- Matriks hak ada di `app/Enums/Peran.php` (16 hak). Owner punya semua hak; Apoteker dan Staff punya daftar sendiri. Sumber keputusannya ada di `docs/keputusan-fase-0.md` bagian 0.1.
- Setiap hak didaftarkan sebagai **Gate** di `AppServiceProvider`. Gate hanya mengizinkan akun berstatus **Aktif**.
- Setiap route dijaga middleware `can:<hak>` di `routes/web.php`. Akses tanpa hak menghasilkan **403**, bukan hanya tombol yang disembunyikan.
- Form Request juga memeriksa hak di `authorize()`, misalnya `SimpanTransaksiRequest`, `SimpanReturRequest`, dan `FilterLaporanRequest`.
- Contoh pembatasan penting:
  - Laporan penjualan dan ekspor hanya untuk Owner.
  - Persetujuan retur hanya untuk Owner.
  - Finalisasi stock opname untuk Owner dan Apoteker.
  - Kelola akun hanya untuk Owner, dan Owner tidak bisa mengubah dirinya sendiri atau Owner lain (`AkunController::pastikanBisaDiubah()`).
- Menu sidebar mengikuti hak (`@can`), jadi pengguna tidak melihat menu yang tidak boleh dibuka.

## 5. Registrasi dan status akun

- Registrasi **selalu** menghasilkan peran Staff dengan status Menunggu, yang diisi di server (`RegisterController`). Isian peran atau status dari form diabaikan.
- Akun Menunggu atau Nonaktif ditolak saat login.
- Middleware `PastikanAkunAktif` memeriksa status di **setiap request**. Akun yang dinonaktifkan Owner saat sedang login langsung dikeluarkan dan cookie tokennya dihapus.
- Hanya Owner yang bisa menyetujui, menolak, atau menonaktifkan akun, dan hanya untuk peran Apoteker atau Staff (`Peran::bisaDiberikan()`).

## 6. Perlindungan data sensitif (HPP dan laba)

- HPP (`harga_pokok`) **tidak diambil dari database** untuk pengguna tanpa hak `lihat-hpp`. Scope `Obat::untukPengguna()` membuang kolom itu dari `SELECT`, jadi menyembunyikannya bukan sekadar urusan CSS. Scope ini dipakai di halaman Obat dan Kasir.
- `harga_pokok` disembunyikan dari serialisasi di `Obat` dan `DetailTransaksi` (`#[Hidden]`).
- Non-Owner tidak bisa mengisi atau mengubah HPP, karena field itu hanya divalidasi bila pengguna punya `lihat-hpp`.
- Laba di dashboard hanya dihitung untuk pengguna yang punya `lihat-hpp`.

## 7. CSRF

- Middleware `VerifyCsrfToken` bawaan Laravel aktif untuk semua route web, tanpa pengecualian.
- Semua form yang mengubah data memakai `@csrf`; PATCH dan DELETE juga memakai `@method`. Form GET (pencarian, filter, ekspor) tidak mengubah data.
- Logout memakai POST (bukan link GET), jadi tidak bisa dipicu dari situs lain.

## 8. XSS

- Semua output memakai `{{ }}`, yang di-escape otomatis.
- Satu-satunya `{!! !!}` ada di `resources/views/components/icon.blade.php`, dan isinya berasal dari daftar path SVG statis di kode, bukan dari input pengguna.
- Data untuk JavaScript kasir dikirim lewat atribut `data-*` yang di-escape, lalu ditulis dengan `textContent`, bukan `innerHTML`.

## 9. SQL injection

- Query memakai Eloquent atau query builder dengan *parameter binding*, termasuk pencarian `like "%{$cari}%"` (nilainya di-bind, bukan disambung ke SQL).
- Raw SQL hanya berupa ekspresi literal tanpa input pengguna: `selectRaw`, `whereRaw`, dan `DB::raw` di `DashboardController`, serta `orderByRaw` di `AkunController`.
- Nilai filter dari URL dibatasi ke daftar yang dikenal sebelum dipakai, misalnya `status` di `ObatController::STATUS`, `periode` di `DashboardController::PERIODE`, dan `format` ekspor dengan `Rule::in(['xlsx','pdf'])`.

## 10. Mass assignment

- Semua model memakai `#[Fillable]` (daftar kolom yang boleh diisi massal).
- `User`: kolom `peran`, `status`, dan `disetujui_oleh` sengaja **tidak** fillable. Kolom ini hanya diubah oleh alur persetujuan Owner. Ada test-nya: `DatabaseSeederTest::test_peran_dan_status_tidak_bisa_diisi_massal`.
- `Retur`: kolom `status` dan `disetujui_oleh` tidak fillable, jadi hanya bisa diubah oleh `ReturController::putuskan()`.
- Controller hanya memakai data hasil validasi (`$request->validated()` atau `safe()->only()`), bukan `$request->all()`.

## 11. Integritas data (stok dan uang)

- **Kasir** (`KasirController::store`):
  - Semuanya berjalan dalam satu `DB::transaction()`.
  - Batch dikunci dengan `lockForUpdate()`, jadi dua kasir tidak bisa menjual stok yang sama.
  - Stok tidak pernah negatif karena alokasi FEFO dibatasi stok batch.
  - Bila satu obat gagal, seluruh transaksi batal.
- **Harga dihitung ulang di server.** Browser hanya mengirim id obat dan jumlah. Harga jual, batch FEFO, dan total diambil dari database, jadi harga tidak bisa dimanipulasi dari browser.
- **Batch kedaluwarsa tidak pernah dijual** dan tidak ada opsi override.
- **Nomor transaksi unik**, dijamin oleh constraint `unique` dan dibentuk dari id transaksi.
- **Retur**: status dan stok dicek ulang di dalam transaksi terkunci saat Owner menyetujui, jadi retur yang sudah diputuskan tidak bisa diputuskan dua kali.
- **Stock opname**: finalisasi mengunci draf dan batch, dan ditolak bila stok akan menjadi negatif.
- **Barang masuk**: header, detail, dan batch disimpan dalam satu transaksi.

## 12. Validasi input

- Semua input yang mengubah data divalidasi dengan Form Request (`app/Http/Requests/*`), dengan batas atas angka, panjang teks, dan pengecekan keberadaan data (`exists`), termasuk penolakan obat yang sudah nonaktif.
- Aturan bisnis dicek di server, bukan hanya di form. Contohnya: jumlah retur ≤ stok batch, uang bayar ≥ total, tanggal kedaluwarsa setelah hari ini, dan no batch tidak boleh dobel.

## 13. Deployment

- `compose.prod.yaml`: aplikasi hanya membuka port ke `127.0.0.1` (diteruskan oleh Nginx di VPS), port MariaDB tidak dibuka ke luar, dan password database diambil dari `.env` produksi.
- `.env`, `.env.backup`, dan `.env.production` ada di `.gitignore`.
- GitHub Actions hanya memakai secret repository (`VPS_HOST`, `VPS_PORT`, `VPS_USER`, `VPS_SSH_KEY`, `VPS_PATH`). Kunci SSH tidak ada di repo.
- Test otomatis harus lulus sebelum deploy (`.github/workflows/deploy.yml`).

## 14. Test yang membuktikan keamanan

| File | Yang diuji |
|---|---|
| `AutentikasiTest` | Registrasi selalu Staff/Menunggu walau form dimanipulasi, akun menunggu/nonaktif ditolak, cookie JWT `HttpOnly`, rate limit login, logout menghapus cookie, akun dinonaktifkan langsung keluar, tamu diarahkan ke login |
| `HakAksesTest` | Setiap peran hanya bisa membuka halaman yang diizinkan (403), menu mengikuti peran, HPP tidak diambil dari database untuk non-Owner |
| `ObatTest` | Apoteker tidak bisa mengisi HPP, HPP tidak tampil untuk non-Owner, Staff tidak bisa mengelola obat |
| `KelolaAkunTest` | Owner tidak bisa mengubah dirinya atau Owner lain, non-Owner tidak bisa mengelola akun |
| `KasirTest` | Batch kedaluwarsa ditolak, stok kurang membatalkan seluruh transaksi, bayar kurang ditolak, HPP tidak dimuat di halaman kasir |
| `ReturTest` / `StockOpnameTest` | Hanya Owner yang memutuskan retur, Staff tidak bisa mengajukan retur atau finalisasi, keputusan tidak bisa diulang |
| `LaporanTest` | Apoteker dan Staff ditolak membuka dan mengekspor laporan |

## 15. Celah yang masih terbuka (rekomendasi)

Diurutkan dari yang paling penting:

1. **Cookie `Secure` belum dipastikan di produksi.** `SESSION_SECURE_COOKIE` tidak ada di `.env.example`. Set `SESSION_SECURE_COOKIE=true` di `.env` produksi (task 11.2 sudah mewajibkan HTTPS).
2. **`APP_DEBUG` harus `false` di produksi.** `.env.example` berisi `APP_DEBUG=true`; bila ikut terbawa, halaman error akan membocorkan detail kode dan konfigurasi (task 11.3).
3. **Belum ada security header**: `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, dan `Strict-Transport-Security`. Bisa ditambahkan di Nginx VPS atau lewat satu middleware.
4. **TrustProxies belum diatur**, padahal aplikasi berada di belakang Nginx. Tanpa ini, IP untuk rate limit bisa terbaca sebagai IP proxy (semua pengguna berbagi satu kuota), dan URL bisa salah skema (http/https).
5. **Reset password oleh Owner tidak mencabut token JWT** yang sudah beredar. Token lama tetap sah sampai kedaluwarsa (maksimal 8 jam). Akun yang dinonaktifkan tetap aman karena dicek per request.
6. **Registrasi belum dibatasi** (tidak ada `throttle`), dan pesan "Email sudah digunakan" memberi tahu bahwa sebuah email terdaftar.
7. **Aturan password masih minimal 8 karakter**, tanpa cek kekuatan atau kebocoran (`Password::defaults()->uncompromised()`).
8. **Dependensi**: `composer audit` melaporkan advisori pada `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing`. Perbarui dengan `composer update "symfony/*"`.
9. **Kredensial dev** (`MARIADB_PASSWORD: secret`, port 3306 terbuka) hanya ada di `compose.yaml` lokal; produksi menimpanya lewat `compose.prod.yaml`. Pastikan VPS selalu memakai kedua file.
