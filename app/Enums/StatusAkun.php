<?php

namespace App\Enums;

enum StatusAkun: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
