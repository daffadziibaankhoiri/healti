@php
    // Dua fitur ini yang membedakan HealTI (stok per batch + FEFO), jadi tampil lebih besar dari sisanya.
    $fiturUtama = [
        ['boxes', 'Stok per batch', 'Setiap obat dicatat per batch lengkap dengan tanggal masuk dan tanggal kedaluwarsa, jadi stok yang hampir habis masa pakainya terlihat sebelum terlambat.'],
        ['receipt', 'Kasir FEFO', 'Saat transaksi, kasir otomatis mengambil batch yang paling dekat kedaluwarsa. Batch yang sudah lewat tanggal tidak bisa dijual.'],
    ];
    $fiturLain = [
        ['trending-up', 'Ringkasan dashboard', 'Penjualan, stok menipis, dan obat mendekati kedaluwarsa dalam satu layar.'],
        ['clipboard-list', 'Stock opname', 'Cocokkan stok sistem dengan stok fisik, lalu catat selisihnya.'],
        ['file-text', 'Laporan penjualan', 'Rekap per periode yang bisa diekspor.'],
        ['shield-check', 'Hak akses per peran', 'Owner, Apoteker, dan Staff melihat menu yang berbeda.'],
    ];
@endphp

<x-layouts.guest title="Beranda">
    <div class="landing-page">
        <header class="landing-topbar">
            <a href="{{ route('beranda') }}" class="landing-logo-link" aria-label="Beranda HealTI">
                <span class="brand-logo brand-logo-mark">
                    <span class="brand-logo-mark"><img src="/healti-logo.webp" alt="" width="24" height="24"></span>
                </span>
            </a>
            <nav class="landing-nav" aria-label="Navigasi utama">
                <a href="#fitur">Fitur</a>
                <x-theme-toggle />
                <a class="auth-link" href="{{ route('login') }}">Masuk</a>
                <a class="landing-nav-cta" href="{{ route('register') }}">Daftar Akun</a>
            </nav>
        </header>

        <main class="landing-main">
            <section class="landing-hero">
                <div class="landing-hero-copy">
                    <h1>Kelola apotek <span>lebih rapi</span>,<br>jualan lebih cepat.</h1>
                    <p class="landing-lead">HealTI mencatat stok obat per batch, memproses transaksi kasir, mencocokkan stok opname, dan menyusun laporan penjualan dalam satu aplikasi.</p>
                    <div class="landing-actions">
                        <a class="landing-primary" href="{{ route('login') }}"><x-icon name="log-in" /> Masuk ke Aplikasi</a>
                        <a class="landing-secondary" href="{{ route('register') }}">Daftar Akun Baru</a>
                    </div>
                    <ul class="landing-trust">
                        <li><x-icon name="lock" /> Akses per peran</li>
                        <li><x-icon name="shield-check" /> Batch &amp; FEFO terlacak</li>
                        <li><x-icon name="file-text" /> Laporan siap cetak</li>
                    </ul>
                </div>
                <div class="landing-hero-media">
                    <div class="landing-photo">
                        <img src="/pharmacy-hero.jpg" alt="Interior apotek dengan rak-rak obat tertata dan meja layanan" width="735" height="490" fetchpriority="high">
                    </div>
                </div>
            </section>

            <section class="landing-features-section" id="fitur" aria-labelledby="fitur-judul">
                <h2 id="fitur-judul">Dibangun di sekitar tanggal kedaluwarsa</h2>
                <p class="landing-features-sub">Obat yang paling dekat kedaluwarsa keluar lebih dulu, dan yang sudah lewat tidak ikut terjual.</p>
                <div class="landing-features">
                    @foreach ($fiturUtama as [$ikon, $judul, $teks])
                        <article class="landing-feature">
                            <span class="landing-feature-icon"><x-icon :name="$ikon" /></span>
                            <h3>{{ $judul }}</h3>
                            <p>{{ $teks }}</p>
                        </article>
                    @endforeach
                </div>
                <ul class="landing-features-lain">
                    @foreach ($fiturLain as [$ikon, $judul, $teks])
                        <li>
                            <x-icon :name="$ikon" />
                            <div>
                                <h3>{{ $judul }}</h3>
                                <p>{{ $teks }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="landing-cta" aria-labelledby="cta-judul">
                <div>
                    <h2 id="cta-judul">Sudah terdaftar sebagai staf apotek?</h2>
                    <p>Masuk dengan akun Anda. Akun baru bisa dipakai setelah disetujui Owner.</p>
                </div>
                <div class="landing-actions">
                    <a class="landing-primary" href="{{ route('login') }}">Masuk ke Aplikasi</a>
                    <a class="landing-cta-ghost" href="{{ route('register') }}">Daftar Akun Baru</a>
                </div>
            </section>
        </main>

        <footer class="landing-footer">
            <p>© {{ date('Y') }} HealTI · Sistem Manajemen Apotek</p>
        </footer>
    </div>
    @vite('resources/js/beranda.js')
</x-layouts.guest>
