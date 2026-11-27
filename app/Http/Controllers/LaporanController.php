<?php

namespace App\Http\Controllers;

use App\Exports\LaporanPenjualanExport;
use App\Http\Requests\FilterLaporanRequest;
use App\Models\DetailTransaksi;
use App\Models\Obat;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan Penjualan (UC03), khusus Owner: per bulan, laba dari harga_pokok, obat terlaris, dan dead stock.
 */
class LaporanController extends Controller
{
    public function index(FilterLaporanRequest $request): View
    {
        return view('laporan.index', $this->data($request->dari(), $request->sampai()));
    }

    public function ekspor(FilterLaporanRequest $request): Response|BinaryFileResponse
    {
        $data = $this->data($request->dari(), $request->sampai());
        $nama = 'laporan-penjualan-'.$data['dari']->format('Ymd').'-'.$data['sampai']->format('Ymd');

        return $request->validated('format') === 'pdf'
            ? Pdf::loadView('laporan.ekspor', [...$data, 'excel' => false])->download("{$nama}.pdf")
            : Excel::download(new LaporanPenjualanExport($data), "{$nama}.xlsx");
    }

    /**
     * Pendapatan = total transaksi; laba = jumlah x (harga - harga_pokok) yang tercatat saat transaksi.
     *
     * @return array<string, mixed>
     */
    private function data(CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        // shortcut: transaksi dalam rentang dimuat lalu dikelompokkan di PHP agar sama di MariaDB dan SQLite (test);
        // pindah ke GROUP BY SQL bila transaksi per rentang sudah puluhan ribu.
        $transaksi = Transaksi::query()
            ->whereBetween('tanggal', [$dari, $sampai])
            ->with('detail.batch.obat')
            ->get();
        $laba = fn (DetailTransaksi $detail): float => $detail->jumlah * ((float) $detail->harga - (float) $detail->harga_pokok);

        $perBulan = $transaksi->groupBy(fn (Transaksi $item): string => $item->tanggal->format('Y-m'));
        $bulanan = collect(CarbonPeriod::create($dari->startOfMonth(), '1 month', $sampai))
            ->map(function ($bulan) use ($perBulan, $laba): array {
                $grup = $perBulan->get($bulan->format('Y-m'), collect());
                $detail = $grup->flatMap->detail;

                return [
                    'periode' => $bulan->translatedFormat('F Y'),
                    'transaksi' => $grup->count(),
                    'item' => (int) $detail->sum('jumlah'),
                    'pendapatan' => (float) $grup->sum('total'),
                    'laba' => (float) $detail->sum($laba),
                ];
            })
            ->values();
        $bulanan = $bulanan->map(function (array $baris, int $i) use ($bulanan): array {
            $sebelumnya = $bulanan[$i - 1]['pendapatan'] ?? 0;

            return [...$baris, 'pertumbuhan' => $sebelumnya > 0 ? ($baris['pendapatan'] - $sebelumnya) / $sebelumnya * 100 : null];
        });

        $semuaDetail = $transaksi->flatMap->detail;
        $terlaris = $semuaDetail
            ->groupBy(fn (DetailTransaksi $detail): int => $detail->batch->id_obat)
            ->map(fn ($grup): array => [
                'nama_obat' => $grup->first()->batch->obat->nama_obat,
                'sku' => $grup->first()->batch->obat->sku,
                'terjual' => (int) $grup->sum('jumlah'),
                'pendapatan' => (float) $grup->sum(fn (DetailTransaksi $detail): float => $detail->jumlah * (float) $detail->harga),
            ])
            ->sortByDesc('terjual')
            ->take(10)
            ->values();

        // Dead stock: obat aktif yang masih berstok tetapi tidak terjual sama sekali dalam rentang ini.
        $deadStock = Obat::query()
            ->whereHas('batch', fn ($query) => $query->where('stok', '>', 0))
            ->whereNotIn('id_obat', $semuaDetail->map(fn (DetailTransaksi $detail): int => $detail->batch->id_obat)->unique())
            ->withSum('batch as total_stok', 'stok')
            ->with('kategori:id_kategori,nama_kategori')
            ->orderBy('nama_obat')
            ->get();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'bulanan' => $bulanan,
            'total' => [
                'transaksi' => $transaksi->count(),
                'item' => (int) $semuaDetail->sum('jumlah'),
                'pendapatan' => (float) $transaksi->sum('total'),
                'laba' => (float) $semuaDetail->sum($laba),
            ],
            'terlaris' => $terlaris,
            'deadStock' => $deadStock,
        ];
    }
}
