<x-layouts.app title="Riwayat Restock">
    <section class="page-heading">
        <div>
            <p class="eyebrow">MANAJEMEN SUPPLIER</p>
            <h1>Riwayat Restock</h1>
            <p class="subtitle">{{ $supplier->nama }} &middot; {{ $supplier->kontak }}{{ $supplier->alamat ? ' · '.$supplier->alamat : '' }}</p>
        </div>
        <x-button variant="secondary" :href="route('supplier.index')"><x-icon name="arrow-left" /> Kembali</x-button>
    </section>

    <section class="panel">
        <div class="table-scroll" role="region" aria-label="Riwayat restock {{ $supplier->nama }}" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">No Faktur</th>
                        <th scope="col">Jenis Obat</th>
                        <th scope="col">Total Unit</th>
                        <th scope="col">Total Pembelian</th>
                        <th scope="col">Dicatat Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarPembelian as $pembelian)
                        <tr>
                            <td><strong>{{ $pembelian->tanggal->translatedFormat('d M Y') }}</strong></td>
                            <td>{{ $pembelian->no_faktur }}</td>
                            <td>{{ $pembelian->detail_count }} obat</td>
                            <td>{{ number_format((int) $pembelian->jumlah_item, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format((float) $pembelian->total, 0, ',', '.') }}</td>
                            <td>{{ $pembelian->pengguna?->nama ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td class="obat-kosong" colspan="6">Belum ada pembelian dari supplier ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftarPembelian->hasPages())
            <div class="obat-pagination">{{ $daftarPembelian->links() }}</div>
        @endif
    </section>
</x-layouts.app>
