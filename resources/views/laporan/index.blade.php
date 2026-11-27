<x-layouts.app title="Laporan Penjualan">
    @php
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
        $angka = fn ($nilai): string => number_format((float) $nilai, 0, ',', '.');
        $periodeTeks = $dari->translatedFormat('d M Y').' – '.$sampai->translatedFormat('d M Y');
        $filter = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()];
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">MANAJEMEN APOTEK</p>
            <h1>Laporan Penjualan</h1>
            <p class="subtitle">Analisis performa penjualan berdasarkan rentang tanggal.</p>
        </div>
        <x-button variant="secondary" data-modal-open="modal-ekspor-laporan"><x-icon name="file-text" /> Ekspor Laporan</x-button>
    </section>

    @if ($errors->any())
        <x-alert tone="error">{{ $errors->first() }}</x-alert>
    @endif

    <form method="GET" action="{{ route('laporan.index') }}" class="panel report-filters">
        <label class="field"><span>Dari tanggal</span>
            <input type="date" name="dari" value="{{ $filter['dari'] }}" max="{{ today()->toDateString() }}" required></label>
        <label class="field"><span>Sampai tanggal</span>
            <input type="date" name="sampai" value="{{ $filter['sampai'] }}" required></label>
        <x-button type="submit"><x-icon name="sliders-horizontal" /> Terapkan Filter</x-button>
    </form>

    <section class="stats-grid" aria-label="Ringkasan laporan">
        @foreach ([
            ['green', 'receipt', 'Total Penjualan', $rupiah($total['pendapatan']), "{$angka($total['transaksi'])} transaksi"],
            ['blue', 'trending-up', 'Laba Kotor', $rupiah($total['laba']), 'dari harga pokok saat transaksi'],
            ['amber', 'boxes', 'Item Terjual', $angka($total['item']), 'unit obat'],
        ] as [$tone, $icon, $label, $nilai, $keterangan])
            <div class="stat-card">
                <div class="stat-icon {{ $tone }}" aria-hidden="true"><x-icon :name="$icon" /></div>
                <div class="stat-copy">
                    <p>{{ $label }}</p>
                    <strong>{{ $nilai }}</strong>
                    <span>{{ $keterangan }}</span>
                </div>
            </div>
        @endforeach
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Penjualan Bulanan</h2>
                <p>{{ $periodeTeks }}</p>
            </div>
            <span class="report-total">Total: {{ $rupiah($total['pendapatan']) }}</span>
        </div>
        <div class="table-scroll" role="region" aria-label="Laporan penjualan bulanan" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Periode</th>
                        <th scope="col">Total Transaksi</th>
                        <th scope="col">Item Terjual</th>
                        <th scope="col">Pendapatan</th>
                        <th scope="col">Laba</th>
                        <th scope="col">Pertumbuhan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bulanan as $baris)
                        <tr>
                            <td><strong>{{ $baris['periode'] }}</strong></td>
                            <td>{{ $angka($baris['transaksi']) }} transaksi</td>
                            <td>{{ $angka($baris['item']) }} item</td>
                            <td><strong>{{ $rupiah($baris['pendapatan']) }}</strong></td>
                            <td>{{ $rupiah($baris['laba']) }}</td>
                            <td>
                                @if ($baris['pertumbuhan'] === null)
                                    <span class="cell-note">-</span>
                                @else
                                    @php $naik = $baris['pertumbuhan'] >= 0; @endphp
                                    <span class="status-pill {{ $naik ? 'safe' : 'danger' }}">{{ $naik ? '▲ +' : '▼ ' }}{{ number_format($baris['pertumbuhan'], 1, ',', '.') }}%<span class="sr-only">{{ $naik ? ', naik' : ', turun' }}</span></span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr class="report-total-row">
                        <th scope="row">Total</th>
                        <td>{{ $angka($total['transaksi']) }} transaksi</td>
                        <td>{{ $angka($total['item']) }} item</td>
                        <td><strong>{{ $rupiah($total['pendapatan']) }}</strong></td>
                        <td><strong>{{ $rupiah($total['laba']) }}</strong></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel restock-panel retur-riwayat-panel">
        <div class="panel-header">
            <div>
                <h2>Obat Terlaris</h2>
                <p>10 obat dengan jumlah terjual terbanyak pada rentang ini.</p>
            </div>
        </div>
        <div class="table-scroll" role="region" aria-label="Obat terlaris" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Peringkat</th>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">Terjual</th>
                        <th scope="col">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terlaris as $i => $obat)
                        <tr>
                            <td>#{{ $i + 1 }}</td>
                            <td><strong>{{ $obat['nama_obat'] }}</strong><span class="sku">{{ $obat['sku'] }}</span></td>
                            <td>{{ $angka($obat['terjual']) }} unit</td>
                            <td>{{ $rupiah($obat['pendapatan']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="obat-kosong" colspan="4">Belum ada penjualan pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel restock-panel retur-riwayat-panel">
        <div class="panel-header">
            <div>
                <h2>Dead Stock</h2>
                <p>Obat yang masih berstok tetapi tidak terjual sama sekali pada rentang ini.</p>
            </div>
        </div>
        <div class="table-scroll" role="region" aria-label="Daftar dead stock" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Stok</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deadStock as $obat)
                        <tr>
                            <td><strong>{{ $obat->nama_obat }}</strong><span class="sku">{{ $obat->sku }}</span></td>
                            <td>{{ $obat->kategori?->nama_kategori ?? '-' }}</td>
                            <td>{{ $angka($obat->total_stok) }} unit</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="obat-kosong" colspan="3">Tidak ada dead stock: semua obat berstok terjual pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <x-modal id="modal-ekspor-laporan" title="Ekspor Laporan" description="Pilih format file untuk periode {{ $periodeTeks }}.">
        <form method="GET" action="{{ route('laporan.ekspor') }}" class="modal-form">
            <input type="hidden" name="dari" value="{{ $filter['dari'] }}">
            <input type="hidden" name="sampai" value="{{ $filter['sampai'] }}">
            <label class="field"><span>Format ekspor</span>
                <select name="format" required>
                    <option value="xlsx">Excel (.xlsx)</option>
                    <option value="pdf">PDF (.pdf)</option>
                </select></label>
            <div class="modal-actions">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit"><x-icon name="file-text" /> Ekspor Sekarang</x-button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
