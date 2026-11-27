{{-- Dipakai PDF (dompdf) dan XLSX (maatwebsite/excel FromView). `$excel` = angka mentah tanpa format Rupiah. --}}
@php
    $uang = fn ($nilai) => $excel ? (float) $nilai : 'Rp '.number_format((float) $nilai, 0, ',', '.');
    $periode = $dari->translatedFormat('d M Y').' – '.$sampai->translatedFormat('d M Y');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan {{ $periode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan HealTI</h1>
    <p>Periode: {{ $periode }}</p>

    <table>
        <tr><th>Total Penjualan</th><td>{{ $uang($total['pendapatan']) }}</td></tr>
        <tr><th>Laba Kotor</th><td>{{ $uang($total['laba']) }}</td></tr>
        <tr><th>Total Transaksi</th><td>{{ $total['transaksi'] }}</td></tr>
        <tr><th>Item Terjual</th><td>{{ $total['item'] }}</td></tr>
    </table>

    <h2>Penjualan Bulanan</h2>
    <table>
        <thead>
            <tr><th>Periode</th><th>Transaksi</th><th>Item</th><th>Pendapatan</th><th>Laba</th></tr>
        </thead>
        <tbody>
            @foreach ($bulanan as $baris)
                <tr>
                    <td>{{ $baris['periode'] }}</td>
                    <td>{{ $baris['transaksi'] }}</td>
                    <td>{{ $baris['item'] }}</td>
                    <td>{{ $uang($baris['pendapatan']) }}</td>
                    <td>{{ $uang($baris['laba']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Obat Terlaris</h2>
    <table>
        <thead>
            <tr><th>Peringkat</th><th>Nama Obat</th><th>SKU</th><th>Terjual</th><th>Pendapatan</th></tr>
        </thead>
        <tbody>
            @forelse ($terlaris as $i => $obat)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $obat['nama_obat'] }}</td>
                    <td>{{ $obat['sku'] }}</td>
                    <td>{{ $obat['terjual'] }}</td>
                    <td>{{ $uang($obat['pendapatan']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada penjualan pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Dead Stock</h2>
    <table>
        <thead>
            <tr><th>Nama Obat</th><th>SKU</th><th>Kategori</th><th>Stok</th></tr>
        </thead>
        <tbody>
            @forelse ($deadStock as $obat)
                <tr>
                    <td>{{ $obat->nama_obat }}</td>
                    <td>{{ $obat->sku }}</td>
                    <td>{{ $obat->kategori?->nama_kategori ?? '-' }}</td>
                    <td>{{ $obat->total_stok }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada dead stock.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
