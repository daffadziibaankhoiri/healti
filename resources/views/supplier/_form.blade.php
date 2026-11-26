@php
    $gagal = $modalGagal === $modalId;
    $isi = fn (string $field) => $gagal ? old($field) : $supplier?->{$field};
@endphp

<x-modal :id="$modalId" :title="$judul" description="Data supplier dipakai saat mencatat barang masuk." :data-buka="$gagal ? 'true' : null">
    <form method="POST" action="{{ $action }}" class="modal-form">
        @csrf
        @if ($supplier)
            @method('PUT')
        @endif
        <input type="hidden" name="_modal" value="{{ $modalId }}">
        <label class="field"><span>Nama supplier</span>
            <input name="nama" value="{{ $isi('nama') }}" placeholder="Contoh: PT Sehat Farma" maxlength="255" required></label>
        <label class="field"><span>Kontak</span>
            <input name="kontak" value="{{ $isi('kontak') }}" placeholder="Nomor telepon atau email" maxlength="50" required></label>
        <label class="field"><span>Alamat (opsional)</span>
            <textarea name="alamat" class="opname-textarea" placeholder="Alamat supplier" maxlength="1000">{{ $isi('alamat') }}</textarea></label>
        <div aria-live="assertive" aria-atomic="true">
            @if ($gagal)
                <p class="form-error"><x-icon name="alert-circle" /> {{ $errors->first() }}</p>
            @endif
        </div>
        <div class="modal-actions">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit">Simpan Supplier</x-button>
        </div>
    </form>
</x-modal>
