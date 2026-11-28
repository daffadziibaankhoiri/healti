<?php

namespace App\Jobs;

use App\Enums\StatusKirim;
use App\Mail\NotifikasiKedaluwarsa;
use App\Models\Notifikasi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * UC10: kirim satu email ringkasan untuk notifikasi baru hasil satu kali cek kedaluwarsa.
 */
class KirimNotifikasiEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /**
     * @param  list<int>  $idNotifikasi
     */
    public function __construct(public array $idNotifikasi, public string $tujuan) {}

    public function handle(): void
    {
        $daftar = Notifikasi::query()->with('batch.obat')->whereKey($this->idNotifikasi)->orderBy('id_notifikasi')->get();

        Mail::to($this->tujuan)->send(new NotifikasiKedaluwarsa($daftar));

        Notifikasi::query()->whereKey($this->idNotifikasi)->update(['status_kirim' => StatusKirim::Terkirim, 'pesan_galat' => null]);
    }

    /**
     * Dipanggil setelah percobaan ketiga gagal.
     */
    public function failed(?Throwable $exception): void
    {
        Notifikasi::query()->whereKey($this->idNotifikasi)->update([
            'status_kirim' => StatusKirim::Gagal,
            'pesan_galat' => mb_substr($exception?->getMessage() ?? 'Gagal mengirim email.', 0, 1000),
        ]);
    }
}
