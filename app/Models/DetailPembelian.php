<?php

namespace App\Models;

use Database\Factories\DetailPembelianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('detail_pembelian', key: 'id_detail_pembelian')]
#[Fillable(['id_pembelian', 'id_obat', 'jumlah', 'harga_beli'])]
class DetailPembelian extends Model
{
    /** @use HasFactory<DetailPembelianFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_beli' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Pembelian, $this>
     */
    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian');
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'id_obat');
    }
}
