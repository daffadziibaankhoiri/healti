<?php

namespace App\Models;

use Database\Factories\PengaturanNotifikasiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan tunggal (satu baris) untuk notifikasi kedaluwarsa.
 */
#[Table('pengaturan_notifikasi', key: 'id_pengaturan')]
#[Fillable(['ambang_hari', 'kanal', 'tujuan', 'jadwal', 'aktif'])]
class PengaturanNotifikasi extends Model
{
    /** @use HasFactory<PengaturanNotifikasiFactory> */
    use HasFactory;

    public const AMBANG_DEFAULT = 90;

    /** WhatsApp ditunda sampai gateway siap (docs/keputusan-fase-0.md, 0.2). */
    public const KANAL = ['email' => 'Email', 'aplikasi' => 'Hanya dalam aplikasi'];

    /**
     * Baris pengaturan satu-satunya, atau nilai default bila belum pernah disimpan.
     */
    public static function saatIni(): self
    {
        return static::query()->firstOrNew([], [
            'ambang_hari' => self::AMBANG_DEFAULT,
            'kanal' => 'email',
            'jadwal' => '08:00:00',
            'aktif' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ambang_hari' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Ambang hari status "Segera". Dibaca sekali per request supaya daftar batch tidak memicu N+1 query.
     */
    public static function ambangHari(): int
    {
        return once(fn (): int => static::query()->value('ambang_hari') ?? self::AMBANG_DEFAULT);
    }
}
