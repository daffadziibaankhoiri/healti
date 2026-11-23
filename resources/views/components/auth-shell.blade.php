@props(['title', 'judul', 'teks', 'poin'])

{{-- Kerangka halaman login/daftar: panel kiri (identitas) + panel kanan (form). --}}
<x-layouts.guest :title="$title">
    <main class="auth-page">
        <div class="auth-theme"><x-theme-toggle /></div>
        <div class="auth-shell">
            <section class="auth-aside" aria-label="Tentang aplikasi HealTI">
                <span class="brand-logo brand-logo-mark on-dark">
                    <span class="brand-logo-mark"><img src="/healti-logo.webp" alt="HealTI" width="26" height="26"></span>
                </span>
                <h1>{{ $judul }}</h1>
                <p>{{ $teks }}</p>
                <ul class="auth-points">
                    @foreach ($poin as $item)
                        <li><x-icon name="check-circle" /> {{ $item }}</li>
                    @endforeach
                </ul>
                <p class="auth-aside-foot">© {{ date('Y') }} HealTI · Sistem Manajemen Apotek</p>
            </section>

            <section class="auth-form-wrap">
                {{ $slot }}
            </section>
        </div>
    </main>
</x-layouts.guest>
