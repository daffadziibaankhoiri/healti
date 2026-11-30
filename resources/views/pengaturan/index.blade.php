<x-layouts.app title="Pengaturan">
    @php
        $isi = fn (string $field) => old($field, $pengaturan->{$field});
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Pengaturan</h1>
            <p class="subtitle">Atur pengingat batch obat yang mendekati tanggal kedaluwarsa.</p>
        </div>
    </section>

    <section class="panel max-w-[640px]">
        <div class="panel-header mb-5">
            <div>
                <h2>Notifikasi Kedaluwarsa</h2>
                <p>Dicek setiap hari pada jam kirim. Batch yang sama hanya diingatkan sekali per hari.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('pengaturan.update') }}" class="modal-form">
            @csrf @method('PUT')
            <label class="field flex-row! items-center gap-2!">
                <input type="hidden" name="aktif" value="0">
                <input type="checkbox" name="aktif" value="1" class="w-auto!" @checked($isi('aktif'))>
                <span>Aktifkan notifikasi kedaluwarsa</span>
            </label>
            <div class="form-grid">
                <label class="field"><span>Ambang pengingat (hari)</span>
                    <input type="number" name="ambang_hari" value="{{ $isi('ambang_hari') }}" min="1" max="365" required></label>
                <label class="field"><span>Jam kirim</span>
                    <input type="time" name="jadwal" value="{{ substr((string) $isi('jadwal'), 0, 5) }}" required></label>
            </div>
            <div class="form-grid">
                <label class="field"><span>Kanal pengiriman</span>
                    <select name="kanal" required>
                        @foreach (\App\Models\PengaturanNotifikasi::KANAL as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($isi('kanal') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                <label class="field"><span>Email tujuan</span>
                    <input type="email" name="tujuan" value="{{ $isi('tujuan') }}" placeholder="owner@apotek.com" maxlength="255"></label>
            </div>
            <p class="sku">Notifikasi selalu tampil di dalam aplikasi. WhatsApp menyusul setelah gateway siap.</p>
            <div aria-live="assertive" aria-atomic="true">
                @if ($errors->any())
                    <p class="form-error"><x-icon name="alert-circle" /> {{ $errors->first() }}</p>
                @endif
            </div>
            <div class="modal-actions">
                <x-button type="submit">Simpan Pengaturan</x-button>
            </div>
        </form>
    </section>
</x-layouts.app>
