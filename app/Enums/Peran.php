<?php

namespace App\Enums;

enum Peran: string
{
    case Owner = 'owner';
    case Apoteker = 'apoteker';
    case Staff = 'staff';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
