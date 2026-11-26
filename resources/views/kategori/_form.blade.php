@php
    $gagal = $modalGagal === $modalId;
    $isi = fn (string $field) => $gagal ? old($field) : $kategori?->{$field};
@endphp

<x-modal :id="$modalId" :title="$judul" description="Nama kategori harus unik." :data-buka="$gagal ? 'true' : null">
    <form method="POST" action="{{ $action }}" class="modal-form">
        @csrf
        @if ($kategori)
            @method('PUT')
        @endif
        <input type="hidden" name="_modal" value="{{ $modalId }}">
        <label class="field"><span>Nama kategori</span>
            <input name="nama_kategori" value="{{ $isi('nama_kategori') }}" placeholder="Contoh: Antibiotik" maxlength="255" required></label>
        <label class="field"><span>Deskripsi (opsional)</span>
            <textarea name="deskripsi" class="opname-textarea" maxlength="1000">{{ $isi('deskripsi') }}</textarea></label>
        <div aria-live="assertive" aria-atomic="true">
            @if ($gagal)
                <p class="form-error"><x-icon name="alert-circle" /> {{ $errors->first() }}</p>
            @endif
        </div>
        <div class="modal-actions">
            <x-button variant="secondary" data-modal-close>Batal</x-button>
            <x-button type="submit">Simpan Kategori</x-button>
        </div>
    </form>
</x-modal>
