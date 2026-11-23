@props(['title' => 'Dashboard'])

@php
    // shortcut: menu belum difilter per peran; filter dengan Gate di Fase 3.5.
    $menu = [
        ['url' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
        ['url' => '/obat', 'label' => 'Manajemen Obat', 'icon' => 'package-check'],
        ['url' => '/kategori', 'label' => 'Kategori Obat', 'icon' => 'boxes'],
        ['url' => '/kasir', 'label' => 'Kasir / Transaksi', 'icon' => 'shopping-cart'],
        ['url' => '/supplier', 'label' => 'Manajemen Supplier', 'icon' => 'truck'],
        ['url' => '/stock-opname', 'label' => 'Stock Opname', 'icon' => 'clipboard-list'],
        ['url' => '/laporan', 'label' => 'Laporan Penjualan', 'icon' => 'file-text'],
        ['url' => '/pengaturan', 'label' => 'Pengaturan', 'icon' => 'settings'],
        ['url' => '/akun', 'label' => 'Kelola Akun', 'icon' => 'users'],
        ['url' => '/notifikasi', 'label' => 'Notifikasi', 'icon' => 'bell'],
    ];
    $user = auth()->user();
    $initials = $user ? collect(explode(' ', $user->nama))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('') : '?';
    $unread = 0; // Fase 9: jumlah notifikasi belum dibaca
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    {{-- Tema diterapkan sebelum first paint supaya tidak berkedip. --}}
    <script>(function(){try{var s=localStorage.getItem('healti-theme');var d=s?s==='dark':matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <span class="brand-logo brand-logo-mark">
                <span class="brand-logo-mark"><img src="/healti-logo.webp" alt="HealTI" width="22" height="22"></span>
            </span>
        </div>
        <button type="button" class="mobile-close" data-sidebar-close aria-label="Tutup menu"><x-icon name="x" width="20" /></button>

        <div class="side-label">MENU UTAMA</div>
        <nav class="nav-list" aria-label="Navigasi utama">
            @foreach ($menu as $item)
                @php $active = request()->is(ltrim($item['url'], '/')); @endphp
                <a href="{{ url($item['url']) }}" @class(['nav-item', 'active' => $active]) @if ($active) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="side-label side-label-bottom">AKUN</div>
        <div class="profile-menu">
            <button type="button" class="user-card" data-toggle="profile-popover" aria-expanded="false" aria-haspopup="menu" aria-label="Buka menu profil pengguna">
                <div class="avatar">{{ $initials }}</div>
                <div>
                    <strong>{{ $user?->nama ?? 'Tamu' }}</strong>
                    <span>{{ $user?->peran?->label() ?? '-' }}</span>
                </div>
                <x-icon name="chevron-down" />
            </button>
            <div class="profile-popover" id="profile-popover" role="menu" aria-label="Menu profil pengguna" hidden>
                <div class="profile-popover-head">
                    <strong>{{ $user?->nama ?? 'Tamu' }}</strong>
                    <span>{{ $user?->email }}</span>
                    <span class="profile-role"><x-icon name="shield-check" />{{ $user?->peran?->label() ?? '-' }}</span>
                </div>
                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="profile-logout" role="menuitem"><x-icon name="log-out" />Keluar / Logout</button>
                    </form>
                @endif
            </div>
        </div>
    </aside>

    <button type="button" class="sidebar-backdrop" data-sidebar-close aria-label="Tutup sidebar" hidden></button>

    <main class="main-content">
        <header class="topbar">
            <button type="button" class="menu-button" data-sidebar-open aria-label="Buka menu"><x-icon name="menu" width="22" /></button>
            <div class="breadcrumbs">
                <span>Workspace</span><strong>/</strong><b>{{ $title }}</b>
            </div>

            <div class="topbar-actions">
                <button type="button" class="icon-button theme-toggle" data-theme-toggle aria-label="Ganti mode terang/gelap">
                    <x-icon name="sun" class="dark:hidden" />
                    <x-icon name="moon" class="hidden dark:block" />
                </button>

                <div class="notification-menu">
                    <button type="button" class="icon-button notification-button" data-toggle="notification-popover" aria-expanded="false" aria-label="Notifikasi, {{ $unread }} belum dibaca">
                        <x-icon name="bell" />
                        @if ($unread > 0)
                            <span class="notification-dot" aria-hidden="true">{{ $unread }}</span>
                        @endif
                    </button>
                    <div class="notification-popover" id="notification-popover" role="dialog" aria-label="Notifikasi penting" hidden>
                        <div class="notification-popover-header">
                            <div><strong>Notifikasi</strong><span>Perlu perhatian hari ini</span></div>
                        </div>
                        <p class="px-[18px] py-6 text-center text-[12px] text-fg-muted">Belum ada notifikasi.</p>
                    </div>
                </div>

                <div class="top-avatar" title="{{ $user?->nama }}">{{ $initials }}</div>
            </div>
        </header>

        <div class="page-wrap">
            @foreach (['success', 'error', 'warning', 'info'] as $tone)
                @if (session($tone))
                    <x-alert :tone="$tone">{{ session($tone) }}</x-alert>
                @endif
            @endforeach

            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
