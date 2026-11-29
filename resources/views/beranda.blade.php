@php
    $fitur = [
        ['trending-up', 'Ringkasan Real-time', 'Penjualan, stok, dan obat mendekati kedaluwarsa diperbarui setiap hari.'],
        ['boxes', 'Manajemen Obat', 'Lacak stok per batch, tanggal masuk, dan status FEFO tiap obat.'],
        ['receipt', 'Kasir FEFO', 'Batch terdekat yang belum kedaluwarsa dipilih otomatis saat transaksi.'],
        ['clipboard-list', 'Stock Opname', 'Cocokkan stok sistem dengan stok fisik dan ajukan adjustment.'],
        ['file-text', 'Laporan Penjualan', 'Analisis performa penjualan per periode, lengkap dengan pertumbuhan.'],
        ['shield-check', 'Akses Berbasis Role', 'Owner, Apoteker, dan Staff dengan hak akses yang berbeda.'],
    ];
@endphp

<x-layouts.guest title="Beranda">
    <div class="landing-page">
        <header class="landing-topbar">
            <a href="{{ route('beranda') }}" class="landing-logo-link" aria-label="HealTI — beranda">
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
                    <p class="landing-badge"><x-icon name="shield-check" /> Sistem manajemen apotek terpadu</p>
                    <h1>Kelola apotek <span>lebih rapi</span>,<br>jualan lebih cepat.</h1>
                    <p class="landing-lead">Pantau stok obat, proses transaksi kasir, cocokkan stok opname, dan pantau laporan penjualan — semuanya dalam satu aplikasi.</p>
                    <div class="landing-actions">
                        <a class="landing-primary" href="{{ route('login') }}"><x-icon name="log-in" /> Masuk ke Aplikasi</a>
                        <a class="landing-secondary" href="{{ route('register') }}">Daftar Akun Baru <x-icon name="arrow-right" /></a>
                    </div>
                    <ul class="landing-trust">
                        <li><x-icon name="lock" /> Akses per role</li>
                        <li><x-icon name="shield-check" /> Batch &amp; FEFO terlacak</li>
                        <li><x-icon name="file-text" /> Laporan siap cetak</li>
                    </ul>
                </div>
                <div class="landing-hero-media">
                    <div class="landing-photo">
                        <img src="/pharmacy-hero.jpg" alt="Interior apotek HealTI dengan rak-rak obat tertata dan meja layanan" width="735" height="490">
                    </div>
                </div>
            </section>

            <section class="landing-features-section" id="fitur" aria-labelledby="fitur-judul">
                <h2 id="fitur-judul">Semua yang dibutuhkan apotek dalam satu tempat</h2>
                <p class="landing-features-sub">Dirancang untuk Owner, Apoteker, dan Staff.</p>
                <div class="landing-features">
                    @foreach ($fitur as [$ikon, $judul, $teks])
                        <article class="landing-feature">
                            <span class="landing-feature-icon"><x-icon :name="$ikon" /></span>
                            <strong>{{ $judul }}</strong>
                            <span>{{ $teks }}</span>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="landing-cta">
                <div>
                    <h2>Siap mulai kelola apotek lebih rapi?</h2>
                    <p>Masuk dengan akun Anda atau daftar akun baru dan tunggu persetujuan Owner.</p>
                </div>
                <div class="landing-actions">
                    <a class="landing-primary" href="{{ route('login') }}">Masuk Sekarang</a>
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
