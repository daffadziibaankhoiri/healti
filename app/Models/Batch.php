<?php

namespace App\Models;

use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Table('batch', key: 'id_batch')]
#[Fillable(['id_obat', 'id_supplier', 'id_pembelian', 'no_batch', 'tgl_masuk', 'tgl_kedaluwarsa', 'harga_beli', 'stok_awal', 'stok'])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    public const FEFO_KEDALUWARSA = 'Kedaluwarsa';

    public const FEFO_SEGERA = 'Segera';

    public const FEFO_AMAN = 'Aman';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_masuk' => 'date',
            'tgl_kedaluwarsa' => 'date',
            'harga_beli' => 'decimal:2',
            'stok_awal' => 'integer',
            'stok' => 'integer',
        ];
    }

    /**
     * Status FEFO dihitung dari tanggal hari ini: Kedaluwarsa bila sudah lewat,
     * Segera bila sisa hari <= ambang di pengaturan notifikasi, selain itu Aman.
     *
     * @return Attribute<string, never>
     */
    protected function statusFefo(): Attribute
    {
        return Attribute::get(function (): string {
            $sisaHari = today()->diffInDays($this->tgl_kedaluwarsa, false);

            return match (true) {
                $sisaHari < 0 => self::FEFO_KEDALUWARSA,
                $sisaHari <= PengaturanNotifikasi::ambangHari() => self::FEFO_SEGERA,
                default => self::FEFO_AMAN,
            };
        });
    }

    /**
     * Batch yang boleh dijual, urut FEFO: berstok, belum lewat tanggal kedaluwarsa, terdekat lebih dulu.
     *
     * @param  Builder<Batch>  $query
     */
    #[Scope]
    protected function layakJual(Builder $query): void
    {
        $query->where('stok', '>', 0)
            ->whereDate('tgl_kedaluwarsa', '>=', today())
            ->orderBy('tgl_kedaluwarsa')
            ->orderBy('id_batch');
    }

    /**
     * Pecah jumlah ke batch layak jual (sudah urut FEFO), mulai dari kedaluwarsa terdekat.
     * Null bila total stok batch layak jual tidak cukup.
     *
     * @param  Collection<int, Batch>  $batchLayak
     * @return list<array{batch: Batch, jumlah: int}>|null
     */
    public static function alokasiFefo(Collection $batchLayak, int $jumlah): ?array
    {
        $alokasi = [];
        foreach ($batchLayak as $batch) {
            if ($jumlah === 0) {
                break;
            }
            $ambil = min($jumlah, $batch->stok);
            $alokasi[] = ['batch' => $batch, 'jumlah' => $ambil];
            $jumlah -= $ambil;
        }

        return $jumlah === 0 ? $alokasi : null;
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'id_obat')->withTrashed();
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
    }

    /**
     * @return BelongsTo<Pembelian, $this>
     */
    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian');
    }

    /**
     * @return HasMany<DetailTransaksi, $this>
     */
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_batch');
    }

    /**
     * @return HasMany<Retur, $this>
     */
    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'id_batch');
    }

    /**
     * @return HasMany<Notifikasi, $this>
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_batch');
    }
}
