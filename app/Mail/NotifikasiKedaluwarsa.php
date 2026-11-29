<?php

namespace App\Mail;

use App\Models\Notifikasi;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiKedaluwarsa extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Notifikasi>  $daftarNotifikasi
     */
    public function __construct(public Collection $daftarNotifikasi) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "HealTI: {$this->daftarNotifikasi->count()} batch obat perlu perhatian",
        );
    }

    public function content(): Content
    {
        $baris = $this->daftarNotifikasi
            ->map(fn (Notifikasi $notifikasi): array => [
                'obat' => $notifikasi->batch->obat?->nama_obat ?? '-',
                'satuan' => $notifikasi->batch->obat?->satuan ?? '',
                'no_batch' => $notifikasi->batch->no_batch,
                'tgl_kedaluwarsa' => $notifikasi->batch->tgl_kedaluwarsa,
                'sisa_hari' => (int) $notifikasi->tanggal->diffInDays($notifikasi->batch->tgl_kedaluwarsa, false),
                'stok' => $notifikasi->batch->stok,
            ])
            ->sortBy('tgl_kedaluwarsa');

        return new Content(
            view: 'mail.notifikasi-kedaluwarsa',
            text: 'mail.notifikasi-kedaluwarsa-teks',
            with: [
                'tanggal' => $this->daftarNotifikasi->first()?->tanggal ?? today(),
                'sudahKedaluwarsa' => $baris->filter(fn (array $item): bool => $item['sisa_hari'] < 0)->values(),
                'segeraKedaluwarsa' => $baris->filter(fn (array $item): bool => $item['sisa_hari'] >= 0)->values(),
            ],
        );
    }
}
