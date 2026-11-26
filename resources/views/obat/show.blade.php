<x-layouts.app title="Detail Obat">
    @php
        $lihatHpp = auth()->user()->can('lihat-hpp');
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
        $toneFefo = [
            App\Models\Batch::FEFO_KEDALUWARSA => 'danger',
            App\Models\Batch::FEFO_SEGERA => 'warning',
            App\Models\Batch::FEFO_AMAN => 'safe',
        ];
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">MANAJEMEN OBAT &middot; {{ $obat->sku }}</p>
            <h1>{{ $obat->nama_obat }}</h1>
            <p class="subtitle">
                {{ $obat->kategori?->nama_kategori ?? '-' }} &middot; {{ $obat->satuan }}
                &middot; Harga jual {{ $rupiah($obat->harga_jual) }}
                @if ($lihatHpp)
                    &middot; HPP {{ $rupiah($obat->harga_pokok) }}
                @endif
                &middot; Stok minimum {{ $obat->stok_minimum }}
                @if ($obat->trashed())
                    &middot; <span class="status-pill danger"><i aria-hidden="true"></i>Nonaktif</span>
                @endif
            </p>
        </div>
        <div class="row-actions">
            <x-button variant="secondary" :href="route('obat.index')"><x-icon name="arrow-left" /> Kembali</x-button>
            @if (! $obat->trashed() && auth()->user()->can('kelola-master'))
                <x-button :href="route('obat.edit', $obat->getKey())"><x-icon name="pencil" /> Ubah Obat</x-button>
            @endif
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Daftar Batch (FEFO)</h2>
                <p>Diurutkan dari tanggal kedaluwarsa terdekat. Total stok: <strong>{{ $daftarBatch->sum('stok') }} {{ $obat->satuan }}</strong>.</p>
            </div>
        </div>

        <div class="table-scroll" role="region" aria-label="Daftar batch {{ $obat->nama_obat }}" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">No Batch</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">Tanggal Masuk</th>
                        <th scope="col">Kedaluwarsa</th>
                        <th scope="col">Stok</th>
                        @if ($lihatHpp)
                            <th scope="col">Harga Beli</th>
                        @endif
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarBatch as $batch)
                        <tr>
                            <td><strong>{{ $batch->no_batch }}</strong></td>
                            <td>{{ $batch->supplier?->nama ?? '-' }}</td>
                            <td>{{ $batch->tgl_masuk->translatedFormat('d M Y') }}</td>
                            <td>{{ $batch->tgl_kedaluwarsa->translatedFormat('d M Y') }}</td>
                            <td>{{ $batch->stok }} / {{ $batch->stok_awal }}</td>
                            @if ($lihatHpp)
                                <td>{{ $rupiah($batch->harga_beli) }}</td>
                            @endif
                            <td><span class="status-pill {{ $toneFefo[$batch->status_fefo] }}"><i aria-hidden="true"></i>{{ $batch->status_fefo }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="{{ $lihatHpp ? 7 : 6 }}">Belum ada batch untuk obat ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
