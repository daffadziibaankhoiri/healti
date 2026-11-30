<x-layouts.app title="Notifikasi">
    @php
        $toneKirim = ['menunggu' => 'warning', 'terkirim' => 'safe', 'gagal' => 'danger'];
        $belumDibaca = $daftarNotifikasi->getCollection()->contains('status_baca', false);
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Notifikasi</h1>
            <p class="subtitle">Total {{ $daftarNotifikasi->total() }} notifikasi kedaluwarsa.</p>
        </div>
        @if ($belumDibaca)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                @csrf @method('PATCH')
                <x-button type="submit" variant="secondary"><x-icon name="check" /> Tandai Semua Dibaca</x-button>
            </form>
        @endif
    </section>

    <section class="panel">
        <div class="table-scroll" role="region" aria-label="Daftar notifikasi" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Detail</th>
                        <th scope="col">Pengiriman</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarNotifikasi as $notifikasi)
                        @php $lewat = $notifikasi->batch->tgl_kedaluwarsa->lt(today()); @endphp
                        <tr>
                            <td>{{ $notifikasi->tanggal->translatedFormat('j M Y') }}</td>
                            <td><span class="status-pill {{ $lewat ? 'danger' : 'warning' }}"><i aria-hidden="true"></i>{{ $lewat ? 'Kedaluwarsa' : 'Segera' }}</span></td>
                            <td>
                                @unless ($notifikasi->status_baca)
                                    <strong>Baru · </strong>
                                @endunless
                                {{ $notifikasi->pesan }}
                            </td>
                            <td>
                                <span class="status-pill {{ $toneKirim[$notifikasi->status_kirim->value] }}"><i aria-hidden="true"></i>{{ \App\Models\PengaturanNotifikasi::KANAL[$notifikasi->kanal] ?? $notifikasi->kanal }}: {{ $notifikasi->status_kirim->label() }}</span>
                                @if ($notifikasi->pesan_galat)
                                    <span class="sku block">{{ $notifikasi->pesan_galat }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($notifikasi->status_baca)
                                    <span class="sku">sudah dibaca</span>
                                @else
                                    <form method="POST" action="{{ route('notifikasi.baca', $notifikasi) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="action-link" aria-label="Tandai dibaca: {{ $notifikasi->batch->obat?->nama_obat }} batch {{ $notifikasi->batch->no_batch }}"><x-icon name="check" /> Tandai dibaca</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="5">Tidak ada notifikasi. Peringatan kedaluwarsa dan stok menipis akan muncul di sini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$daftarNotifikasi" satuan="notifikasi" label="Paginasi daftar notifikasi" />
    </section>
</x-layouts.app>
