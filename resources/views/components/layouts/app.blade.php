@props(['title' => 'Dashboard'])

@php
    $menu = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
        ['route' => 'obat.index', 'label' => 'Manajemen Obat', 'icon' => 'package-check'],
        ['route' => 'kategori.index', 'label' => 'Kategori Obat', 'icon' => 'boxes'],
        ['route' => 'kasir.index', 'label' => 'Kasir / Transaksi', 'icon' => 'shopping-cart'],
        ['route' => 'supplier.index', 'label' => 'Manajemen Supplier', 'icon' => 'truck'],
        ['route' => 'stock-opname.index', 'label' => 'Stock Opname', 'icon' => 'clipboard-list'],
        ['route' => 'laporan.index', 'label' => 'Laporan Penjualan', 'icon' => 'file-text'],
        ['route' => 'pengaturan.index', 'label' => 'Pengaturan', 'icon' => 'settings'],
        ['route' => 'akun.index', 'label' => 'Kelola Akun', 'icon' => 'users'],
        ['route' => 'notifikasi.index', 'label' => 'Notifikasi', 'icon' => 'bell'],
    ];
    $user = auth()->user();
    $initials = $user ? collect(explode(' ', $user->nama))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('') : '?';
    $bolehNotifikasi = $user?->can('notifikasi') ?? false;
    $unread = $bolehNotifikasi ? App\Models\Notifikasi::query()->where('status_baca', false)->count() : 0;
    $notifikasiTerbaru = $unread > 0
        ? App\Models\Notifikasi::query()->with('batch.obat')->where('status_baca', false)->latest('id_notifikasi')->limit(5)->get()
        : collect();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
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
                {{-- Nama hak sama dengan awalan nama route (lihat routes/web.php). --}}
                @can(Str::before($item['route'], '.'))
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}" @class(['nav-item', 'active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                    </a>
                @endcan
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
                <x-theme-toggle />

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
                        @if ($notifikasiTerbaru->isEmpty())
                            <p class="px-[18px] py-6 text-center text-[12px] text-fg-muted">Tidak ada notifikasi baru.</p>
                        @else
                            @include('notifikasi._daftar', ['daftar' => $notifikasiTerbaru])
                        @endif
                        @if ($bolehNotifikasi)
                            <a class="notification-footer" href="{{ route('notifikasi.index') }}">Lihat Semua <x-icon name="arrow-right" /></a>
                        @endif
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
