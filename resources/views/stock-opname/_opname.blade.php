@php
    $toneFefo = [
        App\Models\Batch::FEFO_KEDALUWARSA => 'danger',
        App\Models\Batch::FEFO_SEGERA => 'warning',
        App\Models\Batch::FEFO_AMAN => 'safe',
    ];
    $pesanGagal = $errors->opname->first() ?: $errors->first('opname');
    $kelasSelisih = fn (int $selisih): string => $selisih > 0 ? 'selisih-naik' : ($selisih < 0 ? 'selisih-turun' : 'selisih-nihil');
    $tandaSelisih = fn (int $selisih): string => $selisih > 0 ? "+{$selisih}" : (string) $selisih;
    $perluAdjustment = $draf?->detail->where('selisih', '!=', 0) ?? collect();
@endphp

@if ($pesanGagal)
    <x-alert tone="error">{{ $pesanGagal }}</x-alert>
@endif

@if ($draf)
    <div class="riwayat-adjustment">
        <x-icon name="clipboard-list" />
        <div>
            <strong>Draf opname {{ $draf->area }}</strong>
            <p>Disimpan {{ $draf->updated_at->translatedFormat('d M Y H:i') }}. {{ $perluAdjustment->count() }} batch berselisih, stok belum berubah sampai adjustment disimpan.</p>
        </div>
    </div>
@endif

<section class="panel">
    <form method="POST" action="{{ route('stock-opname.store') }}">
        @csrf
        <div class="obat-toolbar">
            <div class="field-inline">
                <label for="opname-area">Area</label>
                <select id="opname-area" name="area" required>
                    @foreach (App\Models\StockOpname::AREA as $area)
                        <option value="{{ $area }}" @selected(old('area', $draf?->area) === $area)>{{ $area }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="opname-info">
            {{ $daftarBatch->count() }} batch diperiksa. Isi stok fisik hasil hitungan; alasan wajib diisi bila ada selisih.
        </p>

        <div class="table-scroll" role="region" aria-label="Batch yang diperiksa" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama Obat</th>
                        <th scope="col">No Batch</th>
                        <th scope="col">Kedaluwarsa</th>
                        <th scope="col">Stok Sistem</th>
                        <th scope="col">Stok Fisik</th>
                        <th scope="col">Selisih</th>
                        <th scope="col">Alasan</th>
                        <th scope="col">Status FEFO</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarBatch as $batch)
                        @php
                            $id = $batch->id_batch;
                            $fisik = (int) old("fisik.{$id}", $detailDraf->get($id)?->stok_fisik ?? $batch->stok);
                            $selisih = $fisik - $batch->stok;
                        @endphp
                        <tr>
                            <td><strong>{{ $batch->obat->nama_obat }}</strong> <span class="sku">{{ $batch->obat->sku }}</span></td>
                            <td><span class="sku">{{ $batch->no_batch }}</span></td>
                            <td>{{ $batch->tgl_kedaluwarsa->translatedFormat('d M Y') }}</td>
                            <td><strong>{{ $batch->stok }}</strong></td>
                            <td>
                                <input class="opname-input" type="number" name="fisik[{{ $id }}]" value="{{ $fisik }}" min="0" step="1" required
                                    data-opname-fisik data-stok="{{ $batch->stok }}" aria-label="Stok fisik {{ $batch->obat->nama_obat }} batch {{ $batch->no_batch }}">
                            </td>
                            <td><span class="selisih {{ $kelasSelisih($selisih) }}" data-selisih>{{ $tandaSelisih($selisih) }}</span></td>
                            <td>
                                <input class="opname-input opname-alasan" name="alasan[{{ $id }}]" value="{{ old("alasan.{$id}", $detailDraf->get($id)?->alasan) }}" maxlength="255"
                                    placeholder="Wajib bila selisih" aria-label="Alasan selisih {{ $batch->obat->nama_obat }} batch {{ $batch->no_batch }}"
                                    @if ($errors->opname->has("alasan.{$id}")) aria-invalid="true" @endif>
                            </td>
                            <td><span class="status-pill {{ $toneFefo[$batch->status_fefo] }}"><i aria-hidden="true"></i>{{ $batch->status_fefo }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="obat-kosong" colspan="8">Belum ada batch berstok untuk diperiksa. Catat barang masuk di halaman Obat terlebih dahulu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="settings-actions">
            <x-button variant="secondary" type="submit" :disabled="$daftarBatch->isEmpty()"><x-icon name="file-text" /> Simpan Draf</x-button>
            @can('finalisasi-opname')
                <x-button data-modal-open="modal-simpan-adjustment" :disabled="! $draf"><x-icon name="check" /> Simpan Adjustment</x-button>
            @endcan
        </div>
    </form>
</section>

@if ($draf)
    @can('finalisasi-opname')
        <x-modal id="modal-simpan-adjustment" title="Konfirmasi Simpan Adjustment"
            description="{{ $perluAdjustment->count() }} batch akan disesuaikan dengan stok fisik pada draf terakhir.">
            <form method="POST" action="{{ route('stock-opname.finalisasi', $draf) }}" class="modal-form">
                @csrf @method('PATCH')
                <ul class="konfirmasi-rincian">
                    @forelse ($perluAdjustment as $baris)
                        @php $batch = $daftarBatch->firstWhere('id_batch', $baris->id_batch); @endphp
                        <li>
                            <span>{{ $batch?->obat->nama_obat }} ({{ $batch?->no_batch }}): {{ $baris->alasan }}</span>
                            <strong>{{ $baris->stok_sistem }} → {{ $baris->stok_fisik }}
                                <span class="selisih {{ $kelasSelisih($baris->selisih) }}">{{ $tandaSelisih($baris->selisih) }}</span></strong>
                        </li>
                    @empty
                        <li class="konfirmasi-kosong">Tidak ada selisih. Opname dicatat tanpa mengubah stok.</li>
                    @endforelse
                </ul>
                <p class="modal-text">Isian yang belum disimpan sebagai draf tidak ikut. Simpan draf dulu bila ada perubahan.</p>
                <div class="modal-actions">
                    <x-button variant="secondary" data-modal-close>Batal</x-button>
                    <x-button type="submit">Ya, Simpan Adjustment</x-button>
                </div>
            </form>
        </x-modal>
    @endcan
@endif

<section class="panel restock-panel retur-riwayat-panel">
    <div class="panel-header">
        <div>
            <h2>Riwayat Opname</h2>
            <p>Opname yang sudah difinalisasi.</p>
        </div>
    </div>
    <div class="table-scroll" role="region" aria-label="Riwayat opname" tabindex="0">
        <table>
            <thead>
                <tr>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Area</th>
                    <th scope="col">Petugas</th>
                    <th scope="col">Batch Diperiksa</th>
                    <th scope="col">Batch Disesuaikan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayatOpname as $opname)
                    <tr>
                        <td>{{ $opname->tanggal->translatedFormat('d M Y') }}</td>
                        <td>{{ $opname->area }}</td>
                        <td>{{ $opname->pengguna->nama }}</td>
                        <td>{{ $opname->detail_count }} batch</td>
                        <td>{{ $opname->disesuaikan_count }} batch</td>
                    </tr>
                @empty
                    <tr>
                        <td class="obat-kosong" colspan="5">Belum ada opname yang difinalisasi. Riwayat muncul setelah opname di atas disimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$riwayatOpname" satuan="opname" label="Paginasi riwayat opname" />
</section>
