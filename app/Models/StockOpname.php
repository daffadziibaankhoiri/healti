<?php

namespace App\Models;

use App\Enums\StatusOpname;
use Database\Factories\StockOpnameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('stock_opname', key: 'id_opname')]
#[Fillable(['tanggal', 'id_pengguna', 'area', 'status'])]
class StockOpname extends Model
{
    /** @use HasFactory<StockOpnameFactory> */
    use HasFactory;

    /**
     * Area penyimpanan yang bisa dipilih saat opname (mengikuti prototipe medika).
     */
    public const AREA = ['Semua Area', 'Gudang Utama', 'Rak Depan', 'Rak Belakang', 'Kulkas'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => StatusOpname::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /**
     * @return HasMany<DetailStockOpname, $this>
     */
    public function detail(): HasMany
    {
        return $this->hasMany(DetailStockOpname::class, 'id_opname');
    }
}
