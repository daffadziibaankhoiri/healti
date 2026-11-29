<x-layouts.app title="Dashboard">
    @php
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
        $ringkas = fn (float $nilai): string => match (true) {
            $nilai >= 1_000_000 => rtrim(rtrim(number_format($nilai / 1_000_000, 1, ',', '.'), '0'), ',').'jt',
            $nilai >= 1_000 => round($nilai / 1_000).'rb',
            default => (string) round($nilai),
        };
        $toneFefo = [
            App\Models\Batch::FEFO_KEDALUWARSA => 'danger',
            App\Models\Batch::FEFO_SEGERA => 'warning',
            App\Models\Batch::FEFO_AMAN => 'safe',
        ];
        $perluPerhatian = $ringkasan['kedaluwarsa'] + $ringkasan['segera'] + $ringkasan['menipis'];

        // Grafik SVG seperti prototipe: batas atas sumbu Y dibulatkan ke angka "bulat".
        // Tanpa padding di dalam SVG: jarak atas/bawah sudah diberikan CSS (.chart-svg dan .grid-lines sama-sama inset 3px 0 25px).
        [$lebar, $tinggiSvg, $padAtas, $padBawah] = [700, 240, 0, 0];
        $maks = max($grafik['nilai'] ?: [0]);
        $skala = 10 ** floor(log10(max($maks, 1)));
        $batasAtas = $maks <= 0 ? 1_000_000 :collect([1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->first(fn ($langkah) => $maks <= $langkah * $skala) * $skala;
        $tinggi = $tinggiSvg - $padAtas - $padBawah;
        $jumlahTitik = count($grafik['nilai']);
        $titik = collect($grafik['nilai'])->map(fn ($nilai, $i) => [
            'x' => $jumlahTitik === 1 ? $lebar / 2 : $i / ($jumlahTitik - 1) * $lebar,
            'y' => $padAtas + $tinggi - ($nilai / $batasAtas) * $tinggi,
            'nilai' => $nilai,
            'label' => $grafik['label'][$i],
        ]);
        $garis = $titik->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').round($p['x'], 1).' '.round($p['y'], 1))->implode(' ');
        $area = "{$garis} L{$lebar} ".($padAtas + $tinggi)." L0 ".($padAtas + $tinggi).' Z';
        $pertumbuhan = $grafik['sebelumnya'] > 0 ? ($grafik['total'] - $grafik['sebelumnya']) / $grafik['sebelumnya'] * 100 : null;
        $persen = fn (float $nilai): string => ($nilai >= 0 ? '+' : '').number_format($nilai, 1, ',', '.').'%';
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ mb_strtoupper(today()->translatedFormat('l, j F Y')) }}</p>
            <h1>Halo, {{ auth()->user()->nama }}</h1>
            <p class="subtitle">Berikut ringkasan kondisi apotek Anda hari ini.</p>
        </div>
        <div class="quick-actions">
            @can('kasir')
                <x-button :href="route('kasir.index')"><x-icon name="shopping-cart" /> Transaksi Baru</x-button>
            @endcan
            @can('barang-masuk')
                <x-button variant="secondary" :href="route('obat.index')"><x-icon name="package-plus" /> Terima Barang</x-button>
            @endcan
            @can('laporan')
                <x-button variant="secondary" :href="route('laporan.index')"><x-icon name="file-text" /> Cetak Laporan</x-button>
            @endcan
        </div>
    </section>

    <section class="stats-grid" aria-label="Ringkasan angka apotek">
        <a class="stat-card stat-card-link" href="{{ route('obat.index') }}" aria-label="Kelola obat. Total obat: {{ $ringkasan['total_obat'] }}.">
            <div class="stat-icon blue" aria-hidden="true"><x-icon name="package-check" /></div>
            <div class="stat-copy">
                <p>Total Obat</p>
                <strong>{{ number_format($ringkasan['total_obat'], 0, ',', '.') }}</strong>
                <span>obat aktif terdaftar</span>
            </div>
            <x-icon name="arrow-right" class="stat-card-arrow" />
        </a>
        <div class="stat-card">
            <div class="stat-icon green" aria-hidden="true"><x-icon name="receipt" /></div>
            <div class="stat-copy">
                <p>Penjualan Hari Ini</p>
                <strong>{{ $rupiah($ringkasan['penjualan_hari_ini']) }}</strong>
                <span>{{ $ringkasan['transaksi_hari_ini'] }} transaksi
                    @if ($ringkasan['laba_hari_ini'] !== null)
                        · laba {{ $rupiah($ringkasan['laba_hari_ini']) }}
                    @endif
                </span>
            </div>
        </div>
        <a class="stat-card stat-card-link" href="#perlu-perhatian" aria-label="Lihat daftar obat yang perlu perhatian. Perlu perhatian: {{ $perluPerhatian }}.">
            <div class="stat-icon amber" aria-hidden="true"><x-icon name="alert-triangle" /></div>
            <div class="stat-copy">
                <p>Perlu Perhatian</p>
                <strong>{{ $perluPerhatian }}</strong>
                <span>obat perlu ditindaklanjuti</span>
            </div>
            <x-icon name="arrow-right" class="stat-card-arrow" />
        </a>
    </section>

    <section class="dashboard-grid">
        <section class="panel sales-panel">
            <div class="panel-header">
                <div>
                    <h2>Ringkasan Penjualan</h2>
                    <p>{{ App\Http\Controllers\DashboardController::PERIODE[$periode] }}</p>
                </div>
                <form method="GET" action="{{ route('dashboard') }}" class="chart-head-controls">
                    <div class="chart-picker">
                        <label class="sr-only" for="sales-period">Periode penjualan</label>
                        <select id="sales-period" name="periode" data-kirim-saat-berubah>
                            @foreach (App\Http\Controllers\DashboardController::PERIODE as $kunci => $label)
                                <option value="{{ $kunci }}" @selected($periode === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><x-button type="submit" variant="secondary">Terapkan</x-button></noscript>
                </form>
            </div>

            <div class="sales-total">
                <strong>{{ $rupiah($grafik['total']) }}</strong>
                @if ($pertumbuhan !== null)
                    <span class="{{ $pertumbuhan >= 0 ? 'positive' : 'negative' }}">{{ $persen($pertumbuhan) }} <em>dari periode sebelumnya</em></span>
                @endif
            </div>

            <div class="chart">
                <div class="chart-y" aria-hidden="true">
                    @foreach (range(4, 0) as $i)
                        <span>{{ $ringkas($batasAtas / 4 * $i) }}</span>
                    @endforeach
                </div>
                <div class="chart-area">
                    <div class="grid-lines" aria-hidden="true">
                        @foreach (range(1, 5) as $i)
                            <i></i>
                        @endforeach
                    </div>
                    <svg viewBox="0 0 {{ $lebar }} {{ $tinggiSvg }}" preserveAspectRatio="none" role="img" class="chart-svg"
                        aria-label="Grafik penjualan {{ App\Http\Controllers\DashboardController::PERIODE[$periode] }}, total {{ $rupiah($grafik['total']) }}. Tabel angka lengkap tersedia di bawah grafik.">
                        <defs>
                            <linearGradient id="chart-fill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="var(--primary)" stop-opacity=".26" />
                                <stop offset="100%" stop-color="var(--primary)" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <path d="{{ $area }}" fill="url(#chart-fill)" />
                        <path d="{{ $garis }}" fill="none" stroke="var(--primary)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    </svg>
                    @foreach ($titik as $p)
                        <button type="button" class="chart-point" style="left: {{ $p['x'] / $lebar * 100 }}%; top: calc(3px + (100% - 28px) * {{ round($p['y'] / $tinggiSvg, 4) }})"
                            aria-label="{{ $p['label'] }}: {{ $rupiah($p['nilai']) }}">
                            <span class="chart-tooltip" aria-hidden="true"><strong>{{ $p['label'] }}</strong><span>{{ $rupiah($p['nilai']) }}</span></span>
                        </button>
                    @endforeach
                    <div class="chart-x" aria-hidden="true">
                        {{-- 30 label harian terlalu rapat: tampilkan tiap 5 hari. --}}
                        @foreach ($grafik['label'] as $i => $label)
                            @if ($periode === 'bulanan' || $i % 5 === 0)
                                <span>{{ $label }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <details class="chart-data">
                <summary>Lihat angka penjualan</summary>
                <div class="table-scroll" role="region" aria-label="Tabel angka penjualan" tabindex="0">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Periode</th>
                                <th scope="col">Penjualan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($titik as $p)
                                <tr>
                                    <th scope="row">{{ $p['label'] }}</th>
                                    <td>{{ $rupiah($p['nilai']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="chart-total-row">
                                <th scope="row">Total</th>
                                <td>{{ $rupiah($grafik['total']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="panel alert-panel" aria-labelledby="perlu-perhatian">
            <div class="panel-header">
                <div>
                    <h2 id="perlu-perhatian">Perlu Perhatian</h2>
                    <p>Obat yang perlu segera ditindaklanjuti</p>
                </div>
                <a class="link-button" href="{{ route('obat.index') }}">Lihat semua</a>
            </div>
            <ul class="alert-list">
                @foreach ([
                    ['danger', 'alert-triangle', "{$ringkasan['kedaluwarsa']} obat sudah kedaluwarsa", 'Segera pisahkan dari stok aktif', route('obat.index', ['status' => App\Models\Batch::FEFO_KEDALUWARSA])],
                    ['warning', 'clock', "{$ringkasan['segera']} obat mendekati kedaluwarsa", 'Kedaluwarsa dalam '.App\Models\PengaturanNotifikasi::ambangHari().' hari', route('obat.index', ['status' => App\Models\Batch::FEFO_SEGERA])],
                    ['info', 'boxes', "{$ringkasan['menipis']} stok obat menipis", 'Di bawah batas minimum', route('obat.index')],
                ] as [$tone, $icon, $judul, $detail, $url])
                    <li>
                        <a class="alert-item {{ $tone }}" href="{{ $url }}">
                            <span class="alert-symbol" aria-hidden="true"><x-icon :name="$icon" /></span>
                            <span class="alert-copy"><strong>{{ $judul }}</strong><span>{{ $detail }}</span></span>
                            <x-icon name="chevron-right" class="alert-chevron" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </section>

    <section class="panel medicine-panel">
        <div class="panel-header table-title">
            <div>
                <h2>Stok Obat Terbaru</h2>
                <p>Obat yang paling perlu diperhatikan berdasarkan tanggal kedaluwarsa</p>
            </div>
            <x-button variant="secondary" :href="route('obat.index')">Lihat semua obat ({{ $ringkasan['total_obat'] }}) <x-icon name="arrow-right" /></x-button>
        </div>
        <div class="table-scroll" role="region" aria-label="Ringkasan stok obat" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Stok</th>
                        <th scope="col">Kedaluwarsa Terdekat</th>
                        <th scope="col">Status FEFO</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($obatTerdekat as $obat)
                        @php
                            $terdekat = $obat->batchTerdekat();
                            $sisa = (int) today()->diffInDays($terdekat->tgl_kedaluwarsa, false);
                        @endphp
                        <tr>
                            <td><strong>{{ $obat->nama_obat }}</strong><span class="sku">{{ $obat->sku }}</span></td>
                            <td>{{ $obat->kategori?->nama_kategori ?? '-' }}</td>
                            <td><strong @class(['low-stock' => $obat->total_stok < $obat->stok_minimum])>{{ $obat->total_stok }}</strong> {{ $obat->satuan }}</td>
                            <td>
                                {{ $terdekat->tgl_kedaluwarsa->translatedFormat('d M Y') }}
                                <span class="sku">{{ $sisa < 0 ? 'Sudah lewat '.abs($sisa).' hari' : "{$sisa} hari lagi" }}</span>
                            </td>
                            <td><span class="status-pill {{ $toneFefo[$obat->status_fefo] }}"><i aria-hidden="true"></i>{{ $obat->status_fefo }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="obat-kosong" colspan="5">Belum ada obat berstok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @if ($popupNotifikasi->isNotEmpty())
        <x-modal id="modal-popup-notifikasi" title="Notifikasi" description="Perlu perhatian hari ini" data-buka="true">
            @include('notifikasi._daftar', ['daftar' => $popupNotifikasi])
            <div class="modal-actions">
                <x-button variant="secondary" :href="route('notifikasi.index')">Lihat Semua</x-button>
                <x-button data-modal-close>Tutup</x-button>
            </div>
        </x-modal>
    @endif
</x-layouts.app>
