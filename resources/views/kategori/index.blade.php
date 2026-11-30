<x-layouts.app title="Kategori Obat">
    @php
        // Input tersembunyi `_modal` menandai pop-up mana yang dikirim, agar terbuka lagi saat validasi gagal.
        $modalGagal = $errors->any() ? old('_modal') : null;
        $bolehKelola = auth()->user()->can('kelola-master');
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Kategori Obat</h1>
            <p class="subtitle">Kelola kategori dan jenis obat untuk inventaris apotek.</p>
        </div>
        @if ($bolehKelola)
            <x-button data-modal-open="modal-tambah-kategori"><x-icon name="plus" /> Tambah Kategori</x-button>
        @endif
    </section>

    <section class="panel">
        <div class="table-scroll" role="region" aria-label="Daftar kategori obat" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Kategori</th>
                        <th scope="col">Jumlah Obat</th>
                        <th scope="col">Deskripsi</th>
                        @if ($bolehKelola)
                            <th scope="col">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarKategori as $kategori)
                        @php $id = $kategori->getKey(); @endphp
                        <tr>
                            <td><strong>{{ $kategori->nama_kategori }}</strong></td>
                            <td>
                                @if ($kategori->obat_count > 0)
                                    <a class="link-button" href="{{ route('obat.index', ['kategori' => $id]) }}">{{ $kategori->obat_count }} obat</a>
                                @else
                                    <span class="sku">belum ada obat</span>
                                @endif
                            </td>
                            <td>{{ $kategori->deskripsi ?: '-' }}</td>
                            @if ($bolehKelola)
                                <td>
                                    <div class="row-actions">
                                        <button type="button" class="action-link" data-modal-open="modal-ubah-kategori-{{ $id }}" aria-label="Ubah kategori {{ $kategori->nama_kategori }}"><x-icon name="pencil" /> Ubah</button>
                                        <button type="button" class="action-link danger" data-modal-open="modal-hapus-kategori-{{ $id }}" aria-label="Hapus kategori {{ $kategori->nama_kategori }}"><x-icon name="trash-2" /> Hapus</button>
                                    </div>

                                    @include('kategori._form', [
                                        'modalId' => "modal-ubah-kategori-{$id}",
                                        'judul' => 'Edit Kategori',
                                        'tombol' => 'Simpan Perubahan',
                                        'action' => route('kategori.update', $kategori),
                                        'kategori' => $kategori,
                                    ])

                                    <x-modal id="modal-hapus-kategori-{{ $id }}" title="Hapus Kategori" description="Kategori yang masih dipakai obat tidak bisa dihapus.">
                                        <form method="POST" action="{{ route('kategori.destroy', $kategori) }}" class="modal-form">
                                            @csrf @method('DELETE')
                                            <p class="modal-text">Hapus kategori <strong>{{ $kategori->nama_kategori }}</strong>?</p>
                                            <div class="modal-actions">
                                                <x-button variant="secondary" data-modal-close>Batal</x-button>
                                                <x-button type="submit">Hapus Kategori</x-button>
                                            </div>
                                        </form>
                                    </x-modal>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="{{ $bolehKelola ? 4 : 3 }}">Belum ada kategori. Tambahkan kategori agar obat bisa dikelompokkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($bolehKelola)
        @include('kategori._form', [
            'modalId' => 'modal-tambah-kategori',
            'judul' => 'Tambah Kategori',
            'tombol' => 'Simpan Kategori',
            'action' => route('kategori.store'),
            'kategori' => null,
        ])
    @endif
</x-layouts.app>
