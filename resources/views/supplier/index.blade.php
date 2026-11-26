<x-layouts.app title="Manajemen Supplier">
    @php
        // Input tersembunyi `_modal` menandai pop-up mana yang dikirim, agar terbuka lagi saat validasi gagal.
        $modalGagal = $errors->any() ? old('_modal') : null;
        $bolehKelola = auth()->user()->can('kelola-master');
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">MASTER DATA</p>
            <h1>Manajemen Supplier</h1>
            <p class="subtitle">Daftar pemasok obat beserta riwayat restock-nya.</p>
        </div>
        @if ($bolehKelola)
            <x-button data-modal-open="modal-tambah-supplier"><x-icon name="plus" /> Tambah Supplier</x-button>
        @endif
    </section>

    <section class="panel">
        <form method="GET" action="{{ route('supplier.index') }}" class="table-toolbar">
            <div class="search-box">
                <label class="sr-only" for="cari-supplier">Cari supplier berdasarkan nama atau kontak</label>
                <x-icon name="search" />
                <input id="cari-supplier" name="cari" value="{{ $cari }}" placeholder="Cari nama atau kontak supplier...">
            </div>
            <p class="toolbar-count" role="status">{{ $daftarSupplier->count() }} supplier</p>
        </form>

        <div class="table-scroll" role="region" aria-label="Daftar supplier" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Kontak</th>
                        <th scope="col">Alamat</th>
                        <th scope="col">Restock</th>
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
                            <td>
                                {{ $supplier->pembelian_count }} kali
                                @if ($supplier->restock_terakhir)
                                    <span class="sku">Terakhir {{ \Illuminate\Support\Carbon::parse($supplier->restock_terakhir)->translatedFormat('d M Y') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="action-link" href="{{ route('supplier.show', $supplier) }}"><x-icon name="history" /> Riwayat Restock</a>
                                    @if ($bolehKelola)
                                        <button type="button" class="action-link" data-modal-open="modal-ubah-supplier-{{ $id }}"><x-icon name="pencil" /> Ubah</button>
                                        <button type="button" class="action-link danger" data-modal-open="modal-hapus-supplier-{{ $id }}"><x-icon name="trash-2" /> Hapus</button>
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
                        <tr><td class="obat-kosong" colspan="5">Tidak ada supplier yang cocok. <a class="link-button" href="{{ route('supplier.index') }}">Reset pencarian</a></td></tr>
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
