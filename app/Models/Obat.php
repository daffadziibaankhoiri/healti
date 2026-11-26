<?php

namespace App\Models;

use Database\Factories\ObatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
     * Status FEFO obat = status batch berstok dengan kedaluwarsa terdekat (prototipe medika: statusObat).
     * Obat tanpa batch berstok dianggap Kedaluwarsa. Muat relasi `batch` lebih dulu agar tidak N+1.
     *
     * @return Attribute<string, never>
     */
    protected function statusFefo(): Attribute
    {
        return Attribute::get(fn (): string => $this->batchTerdekat()?->status_fefo ?? Batch::FEFO_KEDALUWARSA);
    }

    /**
     * Batch berstok yang akan keluar lebih dulu menurut FEFO.
     */
    public function batchTerdekat(): ?Batch
    {
        return $this->batch->where('stok', '>', 0)->sortBy('tgl_kedaluwarsa')->first();
    }

    /**
     * Versi SQL dari accessor `status_fefo`, supaya filter tetap benar saat dipaginasi.
     *
     * @param  Builder<Obat>  $query
     */
    #[Scope]
    protected function berstatusFefo(Builder $query, string $status): void
    {
        $hariIni = today()->toDateString();
        $batasSegera = today()->addDays(PengaturanNotifikasi::ambangHari())->toDateString();
        $berstok = fn (Builder $batch) => $batch->where('stok', '>', 0);

        match ($status) {
            Batch::FEFO_AMAN => $query
                ->whereHas('batch', $berstok)
                ->whereDoesntHave('batch', fn (Builder $batch) => $berstok($batch)->whereDate('tgl_kedaluwarsa', '<=', $batasSegera)),
            Batch::FEFO_SEGERA => $query
                ->whereHas('batch', fn (Builder $batch) => $berstok($batch)->whereBetween('tgl_kedaluwarsa', [$hariIni, $batasSegera]))
                ->whereDoesntHave('batch', fn (Builder $batch) => $berstok($batch)->whereDate('tgl_kedaluwarsa', '<', $hariIni)),
            Batch::FEFO_KEDALUWARSA => $query->where(fn (Builder $query) => $query
                ->whereDoesntHave('batch', $berstok)
                ->orWhereHas('batch', fn (Builder $batch) => $berstok($batch)->whereDate('tgl_kedaluwarsa', '<', $hariIni))),
            default => null,
        };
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
