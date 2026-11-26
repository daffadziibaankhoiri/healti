@php
    $ubah = $obat->exists;
    $judul = $ubah ? 'Ubah Obat' : 'Tambah Obat';
@endphp

<x-layouts.app :title="$judul">
    <section class="page-heading">
        <div>
            <p class="eyebrow">MANAJEMEN OBAT</p>
            <h1>{{ $judul }}</h1>
            <p class="subtitle">{{ $ubah ? $obat->nama_obat.' · '.$obat->sku : 'Stok obat bertambah lewat barang masuk per batch.' }}</p>
        </div>
        <x-button variant="secondary" :href="$ubah ? route('obat.show', $obat->getKey()) : route('obat.index')"><x-icon name="arrow-left" /> Kembali</x-button>
    </section>

    @if ($errors->any())
        <x-alert tone="error">{{ $errors->first() }}</x-alert>
    @endif

    <section class="panel">
        <form method="POST" action="{{ $ubah ? route('obat.update', $obat->getKey()) : route('obat.store') }}" class="modal-form">
            @csrf
            @if ($ubah)
                @method('PUT')
            @endif
            <div class="form-grid">
                <label class="field"><span>SKU</span>
                    <input name="sku" value="{{ old('sku', $obat->sku) }}" placeholder="Contoh: OBT-PAR-500" maxlength="50" required></label>
                <label class="field"><span>Nama obat</span>
                    <input name="nama_obat" value="{{ old('nama_obat', $obat->nama_obat) }}" placeholder="Contoh: Paracetamol 500mg" maxlength="255" required></label>
                <label class="field"><span>Kategori</span>
                    <select name="id_kategori" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->id_kategori }}" @selected((int) old('id_kategori', $obat->id_kategori) === $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
                        @endforeach
                    </select></label>
                <label class="field"><span>Satuan</span>
                    <input name="satuan" value="{{ old('satuan', $obat->satuan) }}" placeholder="Contoh: strip" maxlength="30" required></label>
                <label class="field"><span>Stok minimum</span>
                    <input type="number" name="stok_minimum" value="{{ old('stok_minimum', $obat->stok_minimum ?? 0) }}" min="0" step="1" required></label>
                <label class="field"><span>Harga jual (Rp)</span>
                    <input type="number" name="harga_jual" value="{{ old('harga_jual', $obat->harga_jual) }}" min="0" step="0.01" required></label>
                @can('lihat-hpp')
                    <label class="field"><span>Harga pokok / HPP (Rp)</span>
                        <input type="number" name="harga_pokok" value="{{ old('harga_pokok', $obat->harga_pokok) }}" min="0" step="0.01" required></label>
                @endcan
            </div>
            <div class="modal-actions">
                <x-button variant="secondary" :href="$ubah ? route('obat.show', $obat->getKey()) : route('obat.index')">Batal</x-button>
                <x-button type="submit">Simpan Obat</x-button>
            </div>
        </form>
    </section>
</x-layouts.app>
