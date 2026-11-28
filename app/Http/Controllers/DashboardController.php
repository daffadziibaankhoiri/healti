<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\DetailTransaksi;
use App\Models\Notifikasi;
use App\Models\Obat;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard (UC03). Isi sama untuk semua peran, kecuali laba (hanya `lihat-hpp`)
 * dan tombol aksi cepat yang mengikuti hak masing-masing peran.
 */
class DashboardController extends Controller
{
    public const PERIODE = ['bulanan' => '6 bulan terakhir', 'harian' => '30 hari terakhir'];

    public function __invoke(Request $request): View
    {
        $hariIni = today();
        $penjualanHariIni = Transaksi::query()->whereDate('tanggal', $hariIni)->selectRaw('count(*) as jumlah, coalesce(sum(total), 0) as total')->first();

        $ringkasan = [
            'total_obat' => Obat::query()->count(),
            'kedaluwarsa' => Obat::query()->berstatusFefo(Batch::FEFO_KEDALUWARSA)->count(),
            'segera' => Obat::query()->berstatusFefo(Batch::FEFO_SEGERA)->count(),
            'menipis' => Obat::query()->whereRaw('stok_minimum > (select coalesce(sum(stok), 0) from batch where batch.id_obat = obat.id_obat)')->count(),
            'transaksi_hari_ini' => (int) $penjualanHariIni->jumlah,
            'penjualan_hari_ini' => (float) $penjualanHariIni->total,
            'laba_hari_ini' => $request->user()->can('lihat-hpp')
                ? (float) DetailTransaksi::query()
                    ->whereHas('transaksi', fn ($query) => $query->whereDate('tanggal', $hariIni))
                    ->sum(DB::raw('jumlah * (harga - harga_pokok)'))
                : null,
        ];

        $periode = array_key_exists((string) $request->query('periode'), self::PERIODE) ? (string) $request->query('periode') : 'bulanan';

        // Obat berstok dengan kedaluwarsa terdekat paling atas, seperti ringkasan stok di prototipe.
        $obatTerdekat = Obat::query()
            ->with(['kategori:id_kategori,nama_kategori', 'batch'])
            ->withSum('batch as total_stok', 'stok')
            ->whereHas('batch', fn ($query) => $query->where('stok', '>', 0))
            ->orderBy(Batch::query()->selectRaw('min(tgl_kedaluwarsa)')->whereColumn('batch.id_obat', 'obat.id_obat')->where('stok', '>', 0))
            ->limit(6)
            ->get();

        // Pop-up seperti NotificationPopup di prototipe: sekali per sesi login (sesi di-invalidate saat logout).
        $popupNotifikasi = collect();
        if ($request->user()->can('notifikasi') && ! $request->session()->has('popup_notifikasi_tampil')) {
            $popupNotifikasi = Notifikasi::query()->with('batch.obat')->where('status_baca', false)->latest('id_notifikasi')->limit(5)->get();
            $request->session()->put('popup_notifikasi_tampil', true);
        }

        return view('dashboard', [
            'popupNotifikasi' => $popupNotifikasi,
            'ringkasan' => $ringkasan,
            'periode' => $periode,
            'grafik' => $this->grafikPenjualan($periode),
            'obatTerdekat' => $obatTerdekat,
        ]);
    }

    /**
     * Total penjualan per hari (30 hari) atau per bulan (6 bulan), plus total periode sebelumnya untuk pertumbuhan.
     *
     * @return array{label: list<string>, nilai: list<float>, total: float, sebelumnya: float}
     */
    private function grafikPenjualan(string $periode): array
    {
        $harian = $periode === 'harian';
        $akhir = CarbonImmutable::today();
        $awal = $harian ? $akhir->subDays(29) : $akhir->subMonths(5)->startOfMonth();
        $awalSebelumnya = $harian ? $awal->subDays(30) : $awal->subMonths(6);

        // shortcut: dikelompokkan di PHP agar sama di MariaDB dan SQLite (test); pakai GROUP BY SQL bila transaksi sudah ratusan ribu.
        $perKunci = Transaksi::query()
            ->where('tanggal', '>=', $awal)
            ->get(['tanggal', 'total'])
            ->groupBy(fn (Transaksi $transaksi): string => $transaksi->tanggal->format($harian ? 'Y-m-d' : 'Y-m'))
            ->map(fn ($grup): float => (float) $grup->sum('total'));

        $label = [];
        $nilai = [];
        for ($tanggal = $awal; $tanggal <= $akhir; $tanggal = $harian ? $tanggal->addDay() : $tanggal->addMonth()) {
            $label[] = $tanggal->translatedFormat($harian ? 'd M' : 'M Y');
            $nilai[] = $perKunci->get($tanggal->format($harian ? 'Y-m-d' : 'Y-m'), 0.0);
        }

        return [
            'label' => $label,
            'nilai' => $nilai,
            'total' => array_sum($nilai),
            'sebelumnya' => (float) Transaksi::query()->where('tanggal', '>=', $awalSebelumnya)->where('tanggal', '<', $awal)->sum('total'),
        ];
    }
}
