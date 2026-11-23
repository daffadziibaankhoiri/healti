<?php

namespace App\Enums;

enum StatusAkun: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu persetujuan',
            default => ucfirst($this->value),
        };
    }

    /**
     * Nada warna badge di tabel (kelas status-pill prototipe).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Aktif => 'safe',
            self::Menunggu => 'warning',
            self::Nonaktif => 'danger',
        };
    }

    /**
     * Pesan saat akun dengan status ini mencoba masuk, atau null bila boleh masuk.
     */
    public function pesanDitolak(): ?string
    {
        return match ($this) {
            self::Aktif => null,
            self::Menunggu => 'Akun Anda belum disetujui Owner.',
            self::Nonaktif => 'Akun Anda dinonaktifkan. Hubungi Owner.',
        };
    }
}
