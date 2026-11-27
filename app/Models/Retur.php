<?php

namespace App\Models;

use App\Enums\AlasanRetur;
use App\Enums\StatusRetur;
use Database\Factories\ReturFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stok batch baru dikurangi saat retur disetujui Owner (keputusan 0.4), jadi `status` dan
 * `disetujui_oleh` tidak masuk fillable: hanya diubah oleh alur persetujuan.
 */
#[Table('retur', key: 'id_retur')]
#[Fillable(['id_supplier', 'id_batch', 'id_pengguna', 'jumlah', 'alasan', 'catatan'])]
class Retur extends Model
{
    /** @use HasFactory<ReturFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'alasan' => AlasanRetur::class,
            'status' => StatusRetur::class,
            'diputuskan_pada' => 'datetime',
        ];
    }

    /**
     * Baris yang boleh dilihat pengguna, aturan sama dengan ReturPolicy::view().
     *
     * @param  Builder<Retur>  $query
     */
    #[Scope]
    protected function terlihatOleh(Builder $query, User $user): void
    {
        if ($user->cannot('setujui-retur')) {
            $query->where('id_pengguna', $user->getKey());
        }
    }

    /**
     * @return Attribute<string, never>
     */
    protected function nomorRetur(): Attribute
    {
        return Attribute::get(fn (): string => 'RTR-'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT));
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'id_batch');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
