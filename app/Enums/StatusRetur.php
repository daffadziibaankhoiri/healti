<?php

namespace App\Enums;

enum StatusRetur: string
{
    case Diproses = 'diproses';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Diproses => 'warning',
            self::Diterima => 'safe',
            self::Ditolak => 'danger',
        };
    }
}
