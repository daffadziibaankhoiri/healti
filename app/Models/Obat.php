<?php

namespace App\Models;

use Database\Factories\ObatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * `harga_pokok` disembunyikan dari serialisasi; tampilkan hanya untuk Owner (Fase 3.6).
 */
#[Table('obat', key: 'id_obat')]
#[Fillable(['sku', 'nama_obat', 'id_kategori', 'satuan', 'stok_minimum', 'harga_jual', 'harga_pokok'])]
#[Hidden(['harga_pokok'])]
class Obat extends Model
{
    /** @use HasFactory<ObatFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_minimum' => 'integer',
            'harga_jual' => 'decimal:2',
            'harga_pokok' => 'decimal:2',
        ];
    }

    /**
     * Kolom `harga_pokok` tidak ikut di-SELECT untuk pengguna tanpa hak `lihat-hpp`,
     * jadi HPP tidak sampai ke view non-Owner sama sekali.
     *
     * @param  Builder<Obat>  $query
     */
    #[Scope]
    protected function untukPengguna(Builder $query, User $user): void
    {
        if ($user->cannot('lihat-hpp')) {
            $query->select(array_map(
                fn (string $kolom): string => "obat.{$kolom}",
                array_diff([$this->getKeyName(), ...$this->getFillable(), 'created_at', 'updated_at', 'deleted_at'], ['harga_pokok']),
            ));
        }
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    /**
     * @return HasMany<Batch, $this>
     */
    public function batch(): HasMany
    {
        return $this->hasMany(Batch::class, 'id_obat');
    }
}
