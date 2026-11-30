<x-layouts.app title="Kasir / Transaksi">
    @php
        $rupiah = fn ($nilai): string => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Manajemen apotek</p>
            <h1>Kasir / Transaksi</h1>
            <p class="subtitle">Batch dipilih otomatis dengan aturan FEFO: yang terdekat kedaluwarsanya dan belum kedaluwarsa.</p>
        </div>
    </section>

    @if ($errors->any())
        <x-alert tone="error">{{ $errors->first() }}</x-alert>
    @endif

    {{-- Diisi JS saat obat yang seluruh batch berstoknya kedaluwarsa dipilih. Tidak ada opsi override. --}}
    <div class="kasir-alert" role="alert" hidden data-kasir-tolak>
        <x-icon name="shield-alert" />
        <div>
            <strong>Transaksi ditolak: obat kedaluwarsa</strong>
            <p><span data-kasir-tolak-nama></span> tidak boleh dijual karena seluruh batch berstoknya sudah kedaluwarsa, sehingga tidak masuk ke keranjang.
                Pisahkan stok tersebut lalu ajukan retur ke supplier.</p>
            <button type="button" class="kasir-alert-tutup" data-kasir-tolak-tutup>Lanjutkan tanpa obat ini</button>
        </div>
    </div>

    <div class="cashier-grid">
        <section class="panel">
            <h2>Tambah Obat ke Transaksi</h2>
            <p class="panel-note">Cari obat berdasarkan nama atau SKU</p>

            <div class="search-box wide">
                <x-icon name="search" />
                <input type="search" placeholder="Cari obat..." aria-label="Cari obat berdasarkan nama atau SKU" data-kasir-cari>
            </div>

            <div class="medicine-results">
                @foreach ($daftarObat as $obat)
                    @php
                        $layak = $obat->batch->filter(fn ($batch) => $batch->tgl_kedaluwarsa->gte(today()));
                        $fefo = $layak->first();
                        $stokLayak = (int) $layak->sum('stok');
                        $kedaluwarsaSemua = ! $fefo && $obat->batch->isNotEmpty();
                    @endphp
                    <button type="button" @class(['result-row', 'ditolak' => ! $fefo]) @disabled(! $fefo && ! $kedaluwarsaSemua)
                        data-kasir-obat="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-cari="{{ mb_strtolower($obat->nama_obat.' '.$obat->sku) }}"
                        data-harga="{{ (float) $obat->harga_jual }}" data-stok="{{ $stokLayak }}" data-kedaluwarsa="{{ $kedaluwarsaSemua ? '1' : '0' }}"
                        data-batch="{{ $fefo?->no_batch }}" data-tgl="{{ $fefo?->tgl_kedaluwarsa->translatedFormat('d M Y') }}"
                        aria-label="{{ $fefo ? "Tambah {$obat->nama_obat}, batch {$fefo->no_batch} ke transaksi" : ($kedaluwarsaSemua ? "{$obat->nama_obat} tidak dapat dijual karena seluruh batch kedaluwarsa" : "{$obat->nama_obat} stok habis") }}">
                        <span>
                            <strong>{{ $obat->nama_obat }}</strong>
                            <small>{{ $obat->kategori?->nama_kategori ?? '-' }} · Stok {{ $stokLayak }}
                                {{ $fefo ? "· FEFO: {$fefo->no_batch}" : ($kedaluwarsaSemua ? '· tidak ada batch layak jual' : '· stok habis') }}</small>
                        </span>
                        <b>{{ $rupiah($obat->harga_jual) }}</b>
                        <x-icon :name="$fefo ? 'plus' : 'alert-triangle'" />
                    </button>
                @endforeach
                <p class="kasir-kosong" @if ($daftarObat->isNotEmpty()) hidden @endif data-kasir-kosong>Tidak ada obat yang cocok. Coba nama lain atau periksa ejaan SKU.</p>
            </div>
        </section>

        <section class="panel cart-panel">
            <div class="panel-header">
                <div>
                    <h2>Detail Transaksi</h2>
                    <p>Kasir: {{ auth()->user()->nama }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('kasir.store') }}" class="cart-form" data-kasir-form
                data-keranjang-awal="{{ json_encode((object) array_map('intval', (array) old('items', []))) }}">
                @csrf
                <div class="empty-cart" data-kasir-kosong-keranjang>
                    <x-icon name="shopping-cart" />
                    <p>Belum ada obat dipilih</p>
                    <span>Pilih obat dari daftar untuk memulai transaksi</span>
                </div>
                <div class="cart-list" data-kasir-keranjang></div>
                <template data-kasir-template>
                    <div class="cart-row" data-kasir-baris>
                        <div>
                            <strong data-isi="nama"></strong>
                            <span class="cart-batch">
                                <span class="cart-batch-lot" data-isi="batch" data-awalan="Batch "></span>
                                <span data-isi="tgl" data-awalan="Kedaluwarsa "></span>
                            </span>
                            <span data-isi="harga"></span>
                        </div>
                        <div class="qty">
                            <button type="button" data-kasir-ubah="-1" aria-label="Kurangi jumlah"><x-icon name="minus" /></button>
                            <input class="qty-input" type="number" min="1" step="1" required aria-label="Jumlah" data-kasir-jumlah>
                            <button type="button" data-kasir-ubah="1" aria-label="Tambah jumlah"><x-icon name="plus" /></button>
                        </div>
                        <button type="button" class="cart-remove" data-kasir-hapus aria-label="Hapus dari keranjang">Hapus</button>
                    </div>
                </template>

                <div class="cart-summary">
                    <div class="summary-line total"><span>Total Pembayaran</span><strong data-kasir-total>Rp 0</strong></div>
                    <label class="field"><span>Uang bayar (Rp)</span>
                        <input type="number" name="bayar" value="{{ old('bayar') }}" min="0" step="1" required data-kasir-bayar></label>
                    <div class="summary-line"><span>Kembalian</span><strong data-kasir-kembalian>Rp 0</strong></div>
                    <x-button type="submit" class="kasir-simpan" disabled data-kasir-simpan>Simpan Transaksi <x-icon name="arrow-right" /></x-button>
                </div>
            </form>
        </section>
    </div>

    @if ($transaksiBaru)
        <x-modal id="modal-transaksi-berhasil" title="Transaksi Berhasil" description="{{ $transaksiBaru->no_transaksi }} · {{ $transaksiBaru->tanggal->translatedFormat('d M Y H:i') }}" data-buka="true">
            <div class="modal-form">
                <ul class="konfirmasi-rincian">
                    @foreach ($transaksiBaru->detail as $detail)
                        <li><span>{{ $detail->batch->obat->nama_obat }} ({{ $detail->batch->no_batch }}) × {{ $detail->jumlah }}</span><strong>{{ $rupiah($detail->jumlah * $detail->harga) }}</strong></li>
                    @endforeach
                </ul>
                <div class="summary-line total"><span>Total</span><strong>{{ $rupiah($transaksiBaru->total) }}</strong></div>
                <div class="summary-line"><span>Bayar</span><strong>{{ $rupiah($transaksiBaru->bayar) }}</strong></div>
                <div class="summary-line"><span>Kembalian</span><strong>{{ $rupiah($transaksiBaru->kembalian) }}</strong></div>
                <div class="modal-actions">
                    <x-button variant="secondary" :href="route('kasir.struk', [$transaksiBaru, 'lebar' => 58])" target="_blank">Struk 58 mm</x-button>
                    <x-button :href="route('kasir.struk', $transaksiBaru)" target="_blank"><x-icon name="receipt" /> Cetak Struk 80 mm</x-button>
                </div>
            </div>
        </x-modal>
    @endif
</x-layouts.app>
