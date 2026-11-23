<?php

namespace App\Enums;

enum AlasanRetur: string
{
    case Rusak = 'rusak';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
