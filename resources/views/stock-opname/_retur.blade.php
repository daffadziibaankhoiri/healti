@php
    $gagal = $errors->retur->any();
    // Kedaluwarsa terdekat (termasuk yang sudah lewat) di urutan atas, seperti prototipe.
    $pilihanBatch = $daftarBatch->where('stok', '>', 0)->sortBy('tgl_kedaluwarsa');
    $batchLama = $pilihanBatch->firstWhere('id_batch', (int) old('id_batch'));
@endphp

@if ($errors->has('retur'))
    <x-alert tone="error">{{ $errors->first('retur') }}</x-alert>
@endif

<section class="panel">
    <div class="panel-header retur-panel-header">
        <div>
            <h2>Retur ke Supplier</h2>
            <p>Ajukan pengembalian obat ke supplier. Stok batch baru berkurang setelah retur diterima Owner.</p>
        </div>
        @can('ajukan-retur')
            <x-button data-modal-open="modal-ajukan-retur"><x-icon name="rotate-ccw" /> Ajukan Retur</x-button>
        @endcan
    </div>
</section>

<section class="panel restock-panel retur-riwayat-panel">
    <div class="panel-header">
        <div>
            <h2>Riwayat Retur</h2>
            <p>Status: Diproses, lalu Diterima atau Ditolak oleh Owner.</p>
        </div>
    </div>

    <div class="table-scroll" role="region" aria-label="Riwayat retur ke supplier" tabindex="0">
        <table class="retur-history-table">
            <thead>
                <tr>
                    <th scope="col">No. Retur</th>
                    <th scope="col">Nama Obat</th>
                    <th scope="col">Nomor Batch</th>
                    <th scope="col">Supplier</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Alasan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Pengaju</th>
                    @can('setujui-retur')
                        <th scope="col">Aksi</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayatRetur as $retur)
                    <tr>
                        <td><strong>{{ $retur->nomor_retur }}</strong></td>
                        <td>{{ $retur->batch->obat->nama_obat }}</td>
                        <td><span class="sku">{{ $retur->batch->no_batch }}</span></td>
                        <td>{{ $retur->supplier->nama }}</td>
                        <td>{{ $retur->jumlah }} unit</td>
                        <td class="retur-alasan-cell">
                            <strong>{{ $retur->alasan->label() }}</strong>
                            @if ($retur->catatan)
                                <span>{{ $retur->catatan }}</span>
                            @endif
                        </td>
                        <td><span class="status-pill {{ $retur->status->tone() }}"><i aria-hidden="true"></i>{{ $retur->status->label() }}</span></td>
                        <td>{{ $retur->created_at->translatedFormat('d M Y') }}</td>
                        <td>{{ $retur->pengaju->nama }}</td>
                        @can('setujui-retur')
                            <td>
                                @if ($retur->status === App\Enums\StatusRetur::Diproses)
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('retur.setujui', $retur) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="action-link" aria-label="Terima retur {{ $retur->nomor_retur }}"><x-icon name="check" /> Terima</button>
                                        </form>
                                        <form method="POST" action="{{ route('retur.tolak', $retur) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="action-link danger" aria-label="Tolak retur {{ $retur->nomor_retur }}"><x-icon name="x" /> Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="cell-note">Tidak ada aksi</span>
                                @endif
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td class="obat-kosong" colspan="10">Belum ada retur. Klik Ajukan Retur untuk mengembalikan batch ke supplier.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$riwayatRetur" satuan="retur" label="Paginasi riwayat retur" />
</section>

@can('ajukan-retur')
    <x-modal id="modal-ajukan-retur" title="Ajukan Retur ke Supplier" description="Pilih batch, isi alasan, lalu catat jumlah obat yang dikembalikan."
        :data-buka="$gagal ? 'true' : null">
        <form method="POST" action="{{ route('retur.store') }}" class="modal-form retur-form">
            @csrf
            <label class="field"><span>Batch obat</span>
                <select name="id_batch" required data-pilih-batch>
                    <option value="">-- Pilih batch --</option>
                    @foreach ($pilihanBatch as $batch)
                        <option value="{{ $batch->id_batch }}" data-supplier="{{ $batch->supplier->nama }}" @selected($batchLama?->id_batch === $batch->id_batch)>
                            {{ $batch->status_fefo === App\Models\Batch::FEFO_KEDALUWARSA ? '[Kedaluwarsa] ' : '' }}{{ $batch->obat->nama_obat }} · {{ $batch->no_batch }} · stok {{ $batch->stok }}
                        </option>
                    @endforeach
                </select></label>
            <label class="field"><span>Supplier (dari batch)</span>
                <input value="{{ $batchLama?->supplier->nama }}" placeholder="Terisi otomatis setelah batch dipilih" readonly data-supplier-batch></label>
            <div class="form-grid">
                <label class="field"><span>Jumlah retur</span>
                    <input type="number" name="jumlah" value="{{ old('jumlah') }}" min="1" step="1" required></label>
                <label class="field"><span>Alasan retur</span>
                    <select name="alasan" required>
                        <option value="">-- Pilih alasan --</option>
                        @foreach (App\Enums\AlasanRetur::cases() as $alasan)
                            <option value="{{ $alasan->value }}" @selected(old('alasan') === $alasan->value)>{{ $alasan->label() }}</option>
                        @endforeach
                    </select></label>
            </div>
            <label class="field"><span>Catatan</span>
                <textarea name="catatan" class="opname-textarea" maxlength="500" placeholder="Contoh: kemasan bocor saat diterima">{{ old('catatan') }}</textarea></label>

            <div aria-live="assertive" aria-atomic="true">
                @if ($gagal)
                    <p class="form-error"><x-icon name="alert-circle" /> {{ $errors->retur->first() }}</p>
                @endif
            </div>
            <div class="modal-actions">
                <x-button variant="secondary" data-modal-close>Batal</x-button>
                <x-button type="submit"><x-icon name="rotate-ccw" /> Ajukan Retur</x-button>
            </div>
        </form>
    </x-modal>
@endcan
