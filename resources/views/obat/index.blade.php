<x-layouts.app title="Manajemen Obat">
    @php
        $bolehKelola = auth()->user()->can('kelola-master');
        $lihatHpp = auth()->user()->can('lihat-hpp');
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">MASTER DATA</p>
            <h1>Manajemen Obat</h1>
            <p class="subtitle">Daftar obat, stok total dari semua batch, dan harganya.</p>
        </div>
        @if ($bolehKelola)
            <x-button :href="route('obat.create')"><x-icon name="plus" /> Tambah Obat</x-button>
        @endif
    </section>

    <section class="panel">
        <form method="GET" action="{{ route('obat.index') }}" class="table-toolbar obat-toolbar">
            <div class="search-box">
                <label class="sr-only" for="cari-obat">Cari obat berdasarkan nama atau SKU</label>
                <x-icon name="search" />
                <input id="cari-obat" name="cari" value="{{ $cari }}" placeholder="Cari nama obat atau SKU...">
            </div>
            <div class="toolbar-filter">
                <label class="toolbar-filter-label" for="filter-kategori-obat">Kategori</label>
                <select id="filter-kategori-obat" name="kategori" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori->id_kategori }}" @selected($idKategori === $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="toolbar-filter">
                <label class="toolbar-filter-label" for="filter-status-obat">Status</label>
                <select id="filter-status-obat" name="status" class="filter-select" onchange="this.form.submit()">
                    @foreach (App\Http\Controllers\ObatController::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <p class="toolbar-count" role="status">{{ $daftarObat->total() }} obat</p>
        </form>

        <div class="table-scroll" role="region" aria-label="Daftar obat" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Stok</th>
                        <th scope="col">Harga Jual</th>
                        @if ($lihatHpp)
                            <th scope="col">HPP</th>
                        @endif
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarObat as $obat)
                        @php
                            $id = $obat->getKey();
                            $stok = (int) $obat->total_stok;
                            [$toneStok, $labelStok] = match (true) {
                                $stok === 0 => ['danger', 'Habis'],
                                $stok <= $obat->stok_minimum => ['warning', 'Menipis'],
                                default => ['safe', 'Aman'],
                            };
                            $nonaktif = $obat->trashed();
                        @endphp
                        <tr>
                            <td><strong>{{ $obat->nama_obat }}</strong><span class="sku">{{ $obat->sku }}</span></td>
                            <td>{{ $obat->kategori?->nama_kategori ?? '-' }}</td>
                            <td>
                                <strong>{{ $stok }} {{ $obat->satuan }}</strong>
                                <span class="status-pill {{ $toneStok }}"><i aria-hidden="true"></i>{{ $labelStok }}</span>
                                <span class="sku">Minimum {{ $obat->stok_minimum }}</span>
                            </td>
                            <td>{{ $rupiah($obat->harga_jual) }}</td>
                            @if ($lihatHpp)
                                <td>{{ $rupiah($obat->harga_pokok) }}</td>
                            @endif
                            <td><span class="status-pill {{ $nonaktif ? 'danger' : 'safe' }}"><i aria-hidden="true"></i>{{ $nonaktif ? 'Nonaktif' : 'Aktif' }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="action-link" href="{{ route('obat.show', $id) }}"><x-icon name="eye" /> Detail</a>
                                    @if ($bolehKelola)
                                        @if ($nonaktif)
                                            <form method="POST" action="{{ route('obat.pulihkan', $id) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="action-link"><x-icon name="rotate-ccw" /> Aktifkan</button>
                                            </form>
                                        @else
                                            <a class="action-link" href="{{ route('obat.edit', $id) }}"><x-icon name="pencil" /> Ubah</a>
                                            <button type="button" class="action-link danger" data-modal-open="modal-nonaktif-obat-{{ $id }}"><x-icon name="trash-2" /> Nonaktifkan</button>
                                        @endif
                                    @endif
                                </div>

                                @if ($bolehKelola && ! $nonaktif)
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
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="{{ $lihatHpp ? 7 : 6 }}">Tidak ada obat yang cocok dengan filter dan pencarian ini. <a class="link-button" href="{{ route('obat.index') }}">Reset filter</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftarObat->hasPages())
            <div class="obat-pagination">{{ $daftarObat->links() }}</div>
        @endif
    </section>
</x-layouts.app>
