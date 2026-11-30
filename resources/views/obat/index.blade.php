<x-layouts.app title="Manajemen Obat">
    @php
        $bolehKelola = auth()->user()->can('kelola-master');
        $lihatHpp = auth()->user()->can('lihat-hpp');
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
        $toneFefo = [
            App\Models\Batch::FEFO_KEDALUWARSA => 'danger',
            App\Models\Batch::FEFO_SEGERA => 'warning',
            App\Models\Batch::FEFO_AMAN => 'safe',
        ];
        $jumlahKolom = 7 + ($lihatHpp ? 1 : 0) + ($bolehKelola ? 1 : 0);
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Manajemen Obat</h1>
            <p class="subtitle">Pantau stok per batch, tanggal kedaluwarsa, dan status FEFO setiap obat.</p>
        </div>
        <div class="row-actions">
            @if ($bolehKelola)
                <x-button variant="secondary" :href="route('obat.create')"><x-icon name="plus" /> Tambah Obat</x-button>
            @endif
            @can('barang-masuk')
                <x-button data-modal-open="modal-barang-masuk"><x-icon name="package-plus" /> Terima Barang Masuk</x-button>
            @endcan
        </div>
    </section>

    <section class="panel">
        <form method="GET" action="{{ route('obat.index') }}" class="obat-toolbar">
            <div class="search-box">
                <x-icon name="search" />
                <input name="cari" value="{{ $cari }}" placeholder="Cari nama obat atau SKU..." aria-label="Cari nama obat atau SKU">
            </div>
            <select name="kategori" aria-label="Filter kategori obat" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($daftarKategori as $kategori)
                    <option value="{{ $kategori->id_kategori }}" @selected($idKategori === $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter status FEFO" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach (App\Http\Controllers\ObatController::STATUS as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            <a class="filter-button" href="{{ route('obat.index') }}"><x-icon name="sliders-horizontal" /> Reset</a>
        </form>

        <div class="table-scroll" role="region" aria-label="Daftar obat" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col" style="width: 34px"><span class="sr-only">Buka batch</span></th>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">SKU</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Total Stok</th>
                        <th scope="col">Batch Terdekat</th>
                        <th scope="col">Status FEFO</th>
                        @if ($lihatHpp)
                            <th scope="col">Harga Pokok</th>
                        @endif
                        @if ($bolehKelola)
                            <th scope="col">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarObat as $obat)
                        @php
                            $id = $obat->getKey();
                            $terdekat = $obat->batchTerdekat();
                            $nonaktif = $obat->trashed();
                        @endphp
                        <tr class="obat-row">
                            <td>
                                <button type="button" class="expand-button" data-expand="batch-obat-{{ $id }}" aria-expanded="false"
                                    aria-controls="batch-obat-{{ $id }}" aria-label="Tampilkan batch {{ $obat->nama_obat }}">
                                    <x-icon name="chevron-right" />
                                </button>
                            </td>
                            <td><strong>{{ $obat->nama_obat }}</strong></td>
                            <td><span class="sku">{{ $obat->sku }}</span></td>
                            <td>{{ $obat->kategori?->nama_kategori ?? '-' }}</td>
                            <td><strong>{{ (int) $obat->total_stok }}</strong> {{ $obat->satuan }}</td>
                            <td>
                                @if ($terdekat)
                                    <strong>{{ $terdekat->tgl_kedaluwarsa->translatedFormat('d M Y') }}</strong>
                                    <span class="sku">{{ $terdekat->no_batch }}</span>
                                @else
                                    <span class="sku">tidak ada batch</span>
                                @endif
                            </td>
                            <td>
                                @if ($nonaktif)
                                    <span class="status-pill danger"><i aria-hidden="true"></i>Nonaktif</span>
                                @else
                                    <span class="status-pill {{ $toneFefo[$obat->status_fefo] }}"><i aria-hidden="true"></i>{{ $obat->status_fefo }}</span>
                                @endif
                            </td>
                            @if ($lihatHpp)
                                <td>{{ $rupiah($obat->harga_pokok) }}</td>
                            @endif
                            @if ($bolehKelola)
                                <td>
                                    <div class="row-actions">
                                        @if ($nonaktif)
                                            <form method="POST" action="{{ route('obat.pulihkan', $id) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="action-link" aria-label="Aktifkan {{ $obat->nama_obat }}"><x-icon name="rotate-ccw" /> Aktifkan</button>
                                            </form>
                                        @else
                                            <a class="action-link" href="{{ route('obat.edit', $id) }}" aria-label="Ubah {{ $obat->nama_obat }}"><x-icon name="pencil" /> Ubah</a>
                                            <button type="button" class="action-link danger" data-modal-open="modal-nonaktif-obat-{{ $id }}" aria-label="Nonaktifkan {{ $obat->nama_obat }}"><x-icon name="trash-2" /> Nonaktifkan</button>
                                        @endif
                                    </div>

                                    @unless ($nonaktif)
                                        <x-modal id="modal-nonaktif-obat-{{ $id }}" title="Nonaktifkan Obat" description="Obat nonaktif tidak muncul di kasir, tetapi riwayatnya tetap tersimpan.">
                                            <form method="POST" action="{{ route('obat.destroy', $id) }}" class="modal-form">
                                                @csrf @method('DELETE')
                                                <p class="modal-text">Nonaktifkan <strong>{{ $obat->nama_obat }}</strong> ({{ $obat->sku }})? Obat bisa diaktifkan kembali dari filter status Nonaktif.</p>
                                                <div class="modal-actions">
                                                    <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                    <x-button type="submit">Nonaktifkan</x-button>
                                                </div>
                                            </form>
                                        </x-modal>
                                    @endunless
                                </td>
                            @endif
                        </tr>

                        {{-- Detail batch tampil tepat di bawah baris obatnya, diurutkan FEFO oleh controller. --}}
                        <tr class="batch-row" id="batch-obat-{{ $id }}" hidden>
                            <td colspan="{{ $jumlahKolom }}">
                                <div class="batch-detail">
                                    <p class="batch-detail-judul">
                                        Detail batch: <strong>{{ $obat->nama_obat }}</strong> ({{ $obat->sku }}) · {{ $obat->batch->count() }} batch
                                    </p>
                                    <table>
                                        <thead>
                                            <tr>
                                                <th scope="col">No. Batch / Lot</th>
                                                <th scope="col">Tanggal Masuk</th>
                                                <th scope="col">Tanggal Kedaluwarsa</th>
                                                <th scope="col">Stok Batch</th>
                                                <th scope="col">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($obat->batch as $batch)
                                                @php $sisaHari = (int) today()->diffInDays($batch->tgl_kedaluwarsa, false); @endphp
                                                <tr>
                                                    <td><strong>{{ $batch->no_batch }}</strong></td>
                                                    <td>{{ $batch->tgl_masuk->translatedFormat('d M Y') }}</td>
                                                    <td>
                                                        {{ $batch->tgl_kedaluwarsa->translatedFormat('d M Y') }}
                                                        <span class="sku">{{ $sisaHari < 0 ? 'lewat '.abs($sisaHari).' hari' : $sisaHari.' hari lagi' }}</span>
                                                    </td>
                                                    <td><strong>{{ $batch->stok }}</strong> {{ $obat->satuan }}</td>
                                                    <td><span class="status-pill {{ $toneFefo[$batch->status_fefo] }}"><i aria-hidden="true"></i>{{ $batch->status_fefo }}</span></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="obat-kosong">Belum ada batch. Stok bertambah lewat barang masuk.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="{{ $jumlahKolom }}">Tidak ada obat yang cocok dengan filter ini. <a class="link-button" href="{{ route('obat.index') }}">Reset filter</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$daftarObat" satuan="obat" label="Pagination daftar obat" />
    </section>

    @can('barang-masuk')
        @include('obat._barang-masuk')
    @endcan
</x-layouts.app>
