<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * XLSX laporan penjualan. Memakai view yang sama dengan PDF, angka ditulis mentah agar bisa dihitung di Excel.
 */
class LaporanPenjualanExport implements FromView, ShouldAutoSize
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private array $data) {}

    public function view(): View
    {
        return view('laporan.ekspor', [...$this->data, 'excel' => true]);
    }
}
