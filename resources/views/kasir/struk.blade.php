@php
    $rupiah = fn ($nilai): string => number_format((float) $nilai, 0, ',', '.');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->no_transaksi }} | {{ config('app.name') }}</title>
    <style>
        @page { size: {{ $lebar }}mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; font: 12px/1.45 "Courier New", monospace; color: #000; }
        .struk { width: {{ $lebar }}mm; margin: 16px auto; padding: 4mm; background: #fff; }
        .tengah { text-align: center; }
        h1 { margin: 0; font-size: 15px; }
        p { margin: 0; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        .baris { display: flex; justify-content: space-between; gap: 8px; }
        .item { margin-bottom: 4px; }
        .tebal { font-weight: 700; }
        .aksi { display: flex; justify-content: center; gap: 8px; margin: 16px 0; font-family: sans-serif; }
        .aksi a, .aksi button { padding: 8px 14px; border: 1px solid #1d4ed8; border-radius: 6px; background: #fff; color: #1d4ed8; font: inherit; text-decoration: none; cursor: pointer; min-height: 44px; }
        .aksi button { background: #1d4ed8; color: #fff; }
        @media print {
            body { background: #fff; }
            .struk { margin: 0; }
            .aksi { display: none; }
        }
    </style>
</head>
<body>
    <main class="struk">
        <div class="tengah">
            <h1>{{ config('app.name') }}</h1>
            <p>Struk Pembelian</p>
        </div>
        <hr>
        <p>{{ $transaksi->no_transaksi }}</p>
        <p>{{ $transaksi->tanggal->translatedFormat('d M Y H:i') }}</p>
        <p>Kasir: {{ $transaksi->pengguna->nama }}</p>
        <hr>
        @foreach ($transaksi->detail as $detail)
            <div class="item">
                <p>{{ $detail->batch->obat->nama_obat }}</p>
                <div class="baris"><span>{{ $detail->jumlah }} x {{ $rupiah($detail->harga) }}</span><span>{{ $rupiah($detail->jumlah * $detail->harga) }}</span></div>
            </div>
        @endforeach
        <hr>
        <div class="baris tebal"><span>TOTAL</span><span>{{ $rupiah($transaksi->total) }}</span></div>
        <div class="baris"><span>Bayar</span><span>{{ $rupiah($transaksi->bayar) }}</span></div>
        <div class="baris"><span>Kembalian</span><span>{{ $rupiah($transaksi->kembalian) }}</span></div>
        <hr>
        <p class="tengah">Terima kasih. Semoga lekas sembuh.</p>
    </main>

    <div class="aksi">
        <a href="{{ route('kasir.struk', [$transaksi, 'lebar' => $lebar === 80 ? 58 : 80]) }}">Ganti ke {{ $lebar === 80 ? 58 : 80 }} mm</a>
        <button type="button" data-cetak>Cetak Struk</button>
    </div>
    <script>
        document.querySelector('[data-cetak]').addEventListener('click', () => window.print());
    </script>
</body>
</html>
