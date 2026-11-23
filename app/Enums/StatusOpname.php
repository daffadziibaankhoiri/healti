<?php

namespace App\Enums;

enum StatusOpname: string
{
    case Draf = 'draf';
    case Final = 'final';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
