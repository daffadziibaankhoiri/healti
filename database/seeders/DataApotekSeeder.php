<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\Obat;
use App\Models\PengaturanNotifikasi;
use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh dari prototipe medika/lib/data.ts. Aman dijalankan berulang: data yang sudah ada dilewati.
 */
class DataApotekSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Tanggal "hari ini" yang dipakai prototipe. Semua tanggal batch digeser sejauh
     * selisihnya dengan hari ini, supaya status FEFO tetap sama seperti di prototipe.
     */
    private const HARI_INI_PROTOTIPE = '2026-09-14';

    public function run(): void
    {
        if (PengaturanNotifikasi::query()->doesntExist()) {
            PengaturanNotifikasi::query()->create(['ambang_hari' => PengaturanNotifikasi::AMBANG_DEFAULT]);
        }

        $kategori = collect(['Antibiotik', 'Analgesik', 'Antialergi', 'Lambung', 'Vitamin'])
            ->mapWithKeys(fn (string $nama): array => [$nama => Kategori::query()->firstOrCreate(['nama_kategori' => $nama])]);

        $supplier = collect([
            ['PT Sehat Farma', '021-555-0182', 'Jakarta Selatan'],
            ['CV Medika Jaya', '0812-8901-2234', 'Bandung'],
            ['Distributor Kimia Farma', '021-700-2200', 'Jakarta Pusat'],
        ])->mapWithKeys(fn (array $data): array => [
            $data[0] => Supplier::query()->firstOrCreate(['nama' => $data[0]], ['kontak' => $data[1], 'alamat' => $data[2]]),
        ]);

        $geser = (int) Carbon::parse(self::HARI_INI_PROTOTIPE)->diffInDays(today());

        foreach ($this->daftarObat() as [$sku, $nama, $namaKategori, $satuan, $hargaJual, $hargaPokok, $daftarBatch]) {
            $obat = Obat::withTrashed()->firstOrCreate(['sku' => $sku], [
                'nama_obat' => $nama,
                'id_kategori' => $kategori[$namaKategori]->id_kategori,
                'satuan' => $satuan,
                'stok_minimum' => 20,
                'harga_jual' => $hargaJual,
                'harga_pokok' => $hargaPokok,
            ]);

            foreach ($daftarBatch as [$noBatch, $tglMasuk, $tglKedaluwarsa, $stok, $namaSupplier]) {
                Batch::query()->firstOrCreate(['id_obat' => $obat->id_obat, 'no_batch' => $noBatch], [
                    'id_supplier' => $supplier[$namaSupplier]->id_supplier,
                    'tgl_masuk' => Carbon::parse($tglMasuk)->addDays($geser),
                    'tgl_kedaluwarsa' => Carbon::parse($tglKedaluwarsa)->addDays($geser),
                    'harga_beli' => $hargaPokok,
                    'stok_awal' => $stok,
                    'stok' => $stok,
                ]);
            }
        }
    }

    /**
     * @return list<array{string, string, string, string, int, int, list<array{string, string, string, int, string}>}>
     */
    private function daftarObat(): array
    {
        return [
            ['OBT-AMD-001', 'Amoxicillin 500mg', 'Antibiotik', 'strip', 18000, 12000, [
                ['LOT-2409-A', '2025-11-05', '2026-08-30', 8, 'CV Medika Jaya'],
                ['LOT-2503-B', '2026-03-12', '2027-03-11', 16, 'PT Sehat Farma'],
            ]],
            ['OBT-PRC-002', 'Paracetamol 500mg', 'Analgesik', 'strip', 8500, 5500, [
                ['LOT-2410-A', '2025-12-01', '2026-11-28', 60, 'PT Sehat Farma'],
                ['LOT-2502-B', '2026-02-18', '2027-02-17', 56, 'CV Medika Jaya'],
                ['LOT-2506-C', '2026-06-10', '2028-06-09', 40, 'Distributor Kimia Farma'],
            ]],
            ['OBT-CET-003', 'Cetirizine 10mg', 'Antialergi', 'strip', 12000, 8000, [
                ['LOT-2412-A', '2026-01-09', '2026-10-05', 12, 'CV Medika Jaya'],
                ['LOT-2505-B', '2026-05-20', '2027-05-19', 6, 'Distributor Kimia Farma'],
            ]],
            ['OBT-OMP-004', 'Omeprazole 20mg', 'Lambung', 'strip', 14500, 9600, [
                ['LOT-2501-A', '2025-10-15', '2027-01-14', 45, 'Distributor Kimia Farma'],
                ['LOT-2507-B', '2026-07-02', '2028-07-01', 37, 'PT Sehat Farma'],
            ]],
            ['OBT-IBU-005', 'Ibuprofen 400mg', 'Analgesik', 'strip', 13500, 9000, [
                ['LOT-2503-X', '2026-03-02', '2028-02-28', 70, 'PT Sehat Farma'],
                ['LOT-2507-Y', '2026-07-15', '2027-07-14', 44, 'CV Medika Jaya'],
            ]],
            ['OBT-LOR-006', 'Loratadine 10mg', 'Antialergi', 'strip', 11000, 7200, [
                ['LOT-2502-L', '2026-02-01', '2027-01-31', 55, 'CV Medika Jaya'],
                ['LOT-2506-M', '2026-06-20', '2026-12-15', 30, 'Distributor Kimia Farma'],
            ]],
            ['OBT-VTC-007', 'Vitamin C 500mg', 'Vitamin', 'strip', 22000, 14500, [
                ['LOT-2411-C', '2025-11-20', '2026-08-15', 6, 'Distributor Kimia Farma'],
                ['LOT-2504-A', '2026-04-11', '2026-09-30', 22, 'PT Sehat Farma'],
                ['LOT-2508-B', '2026-08-01', '2027-07-31', 14, 'CV Medika Jaya'],
            ]],
            ['OBT-ORS-008', 'ORS Powder', 'Vitamin', 'sachet', 6500, 4100, [
                ['LOT-2504-P', '2026-04-25', '2026-10-20', 65, 'CV Medika Jaya'],
                ['LOT-2508-O', '2026-08-05', '2027-08-04', 120, 'Distributor Kimia Farma'],
            ]],
            // Semua batch kedaluwarsa: contoh obat yang harus diblokir di kasir. HPP tidak ada di prototipe, diisi perkiraan.
            ['OBT-TET-009', 'Tetracycline 250mg', 'Antibiotik', 'strip', 9800, 6500, [
                ['LOT-2408-X', '2024-08-10', '2026-03-12', 14, 'PT Sehat Farma'],
                ['LOT-2412-Y', '2024-12-02', '2026-06-18', 9, 'Distributor Kimia Farma'],
            ]],
        ];
    }
}
