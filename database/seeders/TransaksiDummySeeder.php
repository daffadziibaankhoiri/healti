<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data dummy ±500 transaksi selama 6 bulan terakhir untuk uji performa (NF09).
 * Jalankan setelah DatabaseSeeder: `php artisan db:seed --class=TransaksiDummySeeder`.
 *
 * shortcut: stok batch tidak dikurangi supaya 500 transaksi tidak menghabiskan stok contoh; jangan dipakai untuk menguji angka stok.
 */
class TransaksiDummySeeder extends Seeder
{
    use WithoutModelEvents;

    public const JUMLAH_TRANSAKSI = 500;

    public function run(): void
    {
        $idKasir = User::query()->pluck('id_pengguna');
        $daftarBatch = Batch::query()->with('obat:id_obat,harga_jual,harga_pokok')->where('stok', '>', 0)->get();
        if ($idKasir->isEmpty() || $daftarBatch->isEmpty()) {
            throw new RuntimeException('Jalankan DatabaseSeeder dulu: butuh pengguna dan batch berstok.');
        }

        DB::transaction(function () use ($idKasir, $daftarBatch): void {
            for ($i = 0; $i < self::JUMLAH_TRANSAKSI; $i++) {
                $tanggal = now()->subMinutes(fake()->numberBetween(0, 60 * 24 * 182));
                $detail = $daftarBatch->random(fake()->numberBetween(1, 3))->map(fn (Batch $batch): array => [
                    'id_batch' => $batch->id_batch,
                    'jumlah' => fake()->numberBetween(1, 3),
                    'harga' => $batch->obat->harga_jual,
                    'harga_pokok' => $batch->obat->harga_pokok,
                    'created_at' => $tanggal,
                    'updated_at' => $tanggal,
                ]);
                $total = $detail->sum(fn (array $baris): float => $baris['jumlah'] * $baris['harga']);
                $bayar = ceil($total / 50_000) * 50_000;

                $transaksi = Transaksi::query()->create([
                    'no_transaksi' => 'DMY-'.$tanggal->format('Ymd').'-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                    'tanggal' => $tanggal,
                    'id_pengguna' => $idKasir->random(),
                    'total' => $total,
                    'bayar' => $bayar,
                    'kembalian' => $bayar - $total,
                ]);

                DetailTransaksi::query()->insert($detail->map(fn (array $baris): array => [...$baris, 'id_transaksi' => $transaksi->id_transaksi])->all());
            }
        });
    }
}
