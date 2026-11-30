<x-layouts.app title="Manajemen Supplier">
    @php
        // Input tersembunyi `_modal` menandai pop-up mana yang dikirim, agar terbuka lagi saat validasi gagal.
        $modalGagal = $errors->any() ? old('_modal') : null;
        $bolehKelola = auth()->user()->can('kelola-master');
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Manajemen Supplier</h1>
            <p class="subtitle">Kelola data pemasok dan pantau riwayat pembelian obat.</p>
        </div>
        @if ($bolehKelola)
            <x-button data-modal-open="modal-tambah-supplier"><x-icon name="plus" /> Tambah Supplier</x-button>
        @endif
    </section>

    <section class="panel">
        <form method="GET" action="{{ route('supplier.index') }}" class="table-toolbar">
            <div class="search-box">
                <label class="sr-only" for="cari-supplier">Cari supplier berdasarkan nama, kontak, atau alamat</label>
                <x-icon name="search" />
                <input id="cari-supplier" name="cari" value="{{ $cari }}" placeholder="Cari nama, kontak, atau alamat supplier...">
            </div>
            <p class="toolbar-count" role="status" aria-live="polite">{{ $daftarSupplier->count() }} dari {{ $totalSupplier }} supplier</p>
        </form>

        <div class="table-scroll" role="region" aria-label="Daftar supplier" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Supplier</th>
                        <th scope="col">Kontak</th>
                        <th scope="col">Alamat</th>
                        <th scope="col">Total Restock</th>
                        <th scope="col">Nilai Pembelian</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarSupplier as $supplier)
                        @php $id = $supplier->getKey(); @endphp
                        <tr>
                            <td><strong>{{ $supplier->nama }}</strong></td>
                            <td>{{ $supplier->kontak }}</td>
                            <td>{{ $supplier->alamat ?: '-' }}</td>
                            <td>{{ $supplier->pembelian_count }} transaksi</td>
                            <td>{{ $rupiah($supplier->nilai_pembelian) }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="action-link" href="{{ route('supplier.show', $supplier) }}" aria-label="Detail supplier {{ $supplier->nama }}"><x-icon name="file-text" /> Detail</a>
                                    @if ($bolehKelola)
                                        <button type="button" class="action-link" data-modal-open="modal-ubah-supplier-{{ $id }}" aria-label="Ubah supplier {{ $supplier->nama }}"><x-icon name="pencil" /> Ubah</button>
                                        <button type="button" class="action-link danger" data-modal-open="modal-hapus-supplier-{{ $id }}" aria-label="Hapus supplier {{ $supplier->nama }}"><x-icon name="trash-2" /> Hapus</button>
                                    @endif
                                </div>

                                @if ($bolehKelola)
                                    @include('supplier._form', [
                                        'modalId' => "modal-ubah-supplier-{$id}",
                                        'judul' => 'Ubah Supplier',
                                        'action' => route('supplier.update', $supplier),
                                        'supplier' => $supplier,
                                    ])

                                    <x-modal id="modal-hapus-supplier-{{ $id }}" title="Hapus Supplier" description="Supplier yang sudah punya riwayat pembelian tidak bisa dihapus.">
                                        <form method="POST" action="{{ route('supplier.destroy', $supplier) }}" class="modal-form">
                                            @csrf @method('DELETE')
                                            <p class="modal-text">Hapus supplier <strong>{{ $supplier->nama }}</strong>?</p>
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Hapus Supplier</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="6">Tidak ada supplier yang cocok. <a class="link-button" href="{{ route('supplier.index') }}">Reset pencarian</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel restock-panel">
        <div class="panel-header">
            <div>
                <h2>Riwayat Pembelian / Restock</h2>
                <p>Transaksi restock terbaru dari supplier</p>
            </div>
        </div>

        <div class="table-scroll" role="region" aria-label="Riwayat pembelian dari supplier" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">No. Faktur</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($restockTerbaru as $pembelian)
                        <tr>
                            <td><strong>{{ $pembelian->no_faktur }}</strong></td>
                            <td><a class="link-button" href="{{ route('supplier.show', $pembelian->id_supplier) }}">{{ $pembelian->supplier?->nama }}</a></td>
                            <td>{{ $pembelian->tanggal->translatedFormat('d M Y') }}</td>
                            <td>{{ $rupiah($pembelian->total) }}</td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="4">Belum ada transaksi restock. Riwayat muncul setelah barang masuk dicatat di halaman Obat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($bolehKelola)
        @include('supplier._form', [
            'modalId' => 'modal-tambah-supplier',
            'judul' => 'Tambah Supplier',
            'action' => route('supplier.store'),
            'supplier' => null,
        ])
    @endif
</x-layouts.app>
