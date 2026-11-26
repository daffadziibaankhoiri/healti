{{-- Satu baris batch di pop-up Terima Barang Masuk. `$indeks` = '__i__' untuk template yang digandakan JS. --}}
<fieldset class="fieldset barang-masuk-baris" data-baris>
    <legend class="fieldset-label">Obat <span data-nomor-baris>{{ is_int($indeks) ? $indeks + 1 : '' }}</span></legend>
    <div class="form-grid">
        <label class="field barang-masuk-obat"><span>Pilih obat</span>
            <select name="items[{{ $indeks }}][id_obat]" required>
                <option value="">-- Pilih obat --</option>
                @foreach ($pilihanObat as $obat)
                    <option value="{{ $obat->id_obat }}" @selected((int) ($baris['id_obat'] ?? 0) === $obat->id_obat)>{{ $obat->nama_obat }} ({{ $obat->sku }})</option>
                @endforeach
            </select></label>
        <label class="field"><span>Nomor batch / lot</span>
            <input name="items[{{ $indeks }}][no_batch]" value="{{ $baris['no_batch'] ?? '' }}" placeholder="Contoh: LOT-2609-A" maxlength="50" required></label>
        <label class="field"><span>Tanggal kedaluwarsa</span>
            <input type="date" name="items[{{ $indeks }}][tgl_kedaluwarsa]" value="{{ $baris['tgl_kedaluwarsa'] ?? '' }}" min="{{ today()->addDay()->toDateString() }}" required></label>
        <label class="field"><span>Jumlah</span>
            <input type="number" name="items[{{ $indeks }}][jumlah]" value="{{ $baris['jumlah'] ?? '' }}" min="1" step="1" placeholder="Contoh: 24" required></label>
        <label class="field"><span>Harga beli per unit (Rp)</span>
            <input type="number" name="items[{{ $indeks }}][harga_beli]" value="{{ $baris['harga_beli'] ?? '' }}" min="0" step="0.01" placeholder="Contoh: 8500" required></label>
    </div>
    <button type="button" class="action-link danger" data-hapus-baris><x-icon name="trash-2" /> Hapus baris</button>
</fieldset>
