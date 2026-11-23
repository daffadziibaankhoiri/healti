<?php

namespace App\Models;

use Database\Factories\KategoriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kategori', key: 'id_kategori')]
#[Fillable(['nama_kategori', 'deskripsi'])]
class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory;

    /**
     * @return HasMany<Obat, $this>
     */
    public function obat(): HasMany
    {
        return $this->hasMany(Obat::class, 'id_kategori');
    }
}
