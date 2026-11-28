<?php

namespace App\Console\Commands;

use App\Enums\StatusKirim;
use App\Jobs\KirimNotifikasiEmail;
use App\Models\Batch;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * UC09: buat notifikasi untuk batch berstok yang sisa harinya <= ambang (termasuk yang sudah lewat),
 * maksimal satu per batch per hari, lalu antrekan email bila kanalnya Email.
 */
#[Signature('healti:cek-kedaluwarsa')]
#[Description('Buat notifikasi batch obat yang mendekati atau sudah lewat tanggal kedaluwarsa')]
class CekKedaluwarsa extends Command
{
    public function handle(): int
    {
        $pengaturan = PengaturanNotifikasi::saatIni();
        if (! $pengaturan->aktif) {
            $this->info('Notifikasi kedaluwarsa nonaktif.');

            return self::SUCCESS;
        }

        $viaEmail = $pengaturan->kanal === 'email';
        $baru = Batch::query()
            ->with('obat:id_obat,nama_obat')
            ->where('stok', '>', 0)
            ->whereDate('tgl_kedaluwarsa', '<=', today()->addDays($pengaturan->ambang_hari))
            ->get()
            ->map(fn (Batch $batch): Notifikasi => Notifikasi::query()->firstOrCreate(
                ['id_batch' => $batch->id_batch, 'tanggal' => today()],
                [
                    'pesan' => $this->pesan($batch),
                    'kanal' => $pengaturan->kanal,
                    // Kanal "aplikasi" sudah sampai begitu barisnya ada.
                    'status_kirim' => $viaEmail ? StatusKirim::Menunggu : StatusKirim::Terkirim,
                ],
            ))
            ->filter(fn (Notifikasi $notifikasi): bool => $notifikasi->wasRecentlyCreated);

        if ($viaEmail && $baru->isNotEmpty()) {
            $id = $baru->pluck('id_notifikasi')->all();
            if ($pengaturan->tujuan) {
                KirimNotifikasiEmail::dispatch($id, $pengaturan->tujuan);
            } else {
                Notifikasi::query()->whereKey($id)->update(['status_kirim' => StatusKirim::Gagal, 'pesan_galat' => 'Email tujuan belum diisi di Pengaturan.']);
            }
        }

        $this->info("{$baru->count()} notifikasi baru.");

        return self::SUCCESS;
    }

    private function pesan(Batch $batch): string
    {
        $sisaHari = (int) today()->diffInDays($batch->tgl_kedaluwarsa, false);
        $tanggal = $batch->tgl_kedaluwarsa->translatedFormat('j F Y');
        $keterangan = $sisaHari < 0 ? "sudah kedaluwarsa sejak {$tanggal}" : ($sisaHari === 0 ? 'kedaluwarsa hari ini' : "kedaluwarsa dalam {$sisaHari} hari ({$tanggal})");

        return "{$batch->obat->nama_obat} batch {$batch->no_batch} {$keterangan}, sisa stok {$batch->stok}.";
    }
}
