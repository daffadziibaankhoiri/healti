<?php

namespace App\Enums;

enum StatusKirim: string
{
    case Menunggu = 'menunggu';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
