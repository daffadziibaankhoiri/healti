@php
    $gagal = $errors->barangMasuk->any();
    $daftarBaris = $gagal ? array_values(old('items', [])) : [];
    if ($daftarBaris === []) {
        $daftarBaris = [[]];
    }
@endphp

<x-modal id="modal-barang-masuk" class="modal-lebar" title="Terima Barang Masuk" description="Catat batch obat baru yang diterima dari supplier."
    :data-buka="$gagal ? 'true' : null">
    <form method="POST" action="{{ route('barang-masuk.store') }}" class="modal-form">
        @csrf
        <div class="form-grid">
            <label class="field"><span>Pilih supplier</span>
                <select name="id_supplier" required>
                    <option value="">-- Pilih supplier --</option>
                    @foreach ($pilihanSupplier as $supplier)
                        <option value="{{ $supplier->id_supplier }}" @selected((int) old('id_supplier') === $supplier->id_supplier)>{{ $supplier->nama }}</option>
                    @endforeach
                </select></label>
            <label class="field"><span>No faktur</span>
                <input name="no_faktur" value="{{ old('no_faktur') }}" placeholder="Contoh: FKT-24051" maxlength="50" required></label>
            <label class="field"><span>Tanggal terima</span>
                <input type="date" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
        </div>

        <div class="barang-masuk-daftar" data-daftar-baris>
            @foreach ($daftarBaris as $nomor => $baris)
                @include('obat._baris-barang-masuk', ['indeks' => $nomor, 'baris' => $baris])
            @endforeach
        </div>
        <template data-template-baris>
            @include('obat._baris-barang-masuk', ['indeks' => '__i__', 'baris' => []])
        </template>
        <button type="button" class="outline-button barang-masuk-tambah" data-tambah-baris><x-icon name="plus" /> Tambah baris obat</button>

        <div aria-live="assertive" aria-atomic="true">
            @if ($gagal)
                <p class="form-error"><x-icon name="alert-circle" /> {{ $errors->barangMasuk->first() }}</p>
            @endif
        </div>
        <div class="modal-actions">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit">Simpan Barang Masuk</x-button>
        </div>
    </form>
</x-modal>
