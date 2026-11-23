<?php

namespace App\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('supplier', key: 'id_supplier')]
#[Fillable(['nama', 'kontak', 'alamat'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    /**
     * @return HasMany<Pembelian, $this>
     */
    public function pembelian(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'id_supplier');
    }

    /**
     * @return HasMany<Batch, $this>
     */
    public function batch(): HasMany
    {
        return $this->hasMany(Batch::class, 'id_supplier');
    }

    /**
     * @return HasMany<Retur, $this>
     */
    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'id_supplier');
    }
}
