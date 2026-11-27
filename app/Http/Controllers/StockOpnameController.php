<?php

namespace App\Http\Controllers;

use App\Enums\StatusOpname;
use App\Http\Requests\SimpanStockOpnameRequest;
use App\Models\Batch;
use App\Models\Obat;
use App\Models\Retur;
use App\Models\StockOpname;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stock Opname dan Retur ke Supplier (UC08), satu halaman dengan dua tab.
 * Hanya ada satu draf opname aktif; stok batch baru berubah saat draf difinalisasi.
 */
class StockOpnameController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'retur' ? 'retur' : 'opname';

        $draf = StockOpname::query()->where('status', StatusOpname::Draf)->with('detail')->latest('id_opname')->first();
        $detailDraf = $draf?->detail->keyBy('id_batch') ?? collect();

        // shortcut: semua batch berstok tampil dalam satu form; tambah filter/paginasi bila batch sudah ratusan.
        $daftarBatch = Batch::query()
            ->with(['obat', 'supplier'])
            ->where(fn ($query) => $query->where('stok', '>', 0)->orWhereIn('id_batch', $detailDraf->keys()))
            ->orderBy(Obat::withTrashed()->select('nama_obat')->whereColumn('obat.id_obat', 'batch.id_obat'))
            ->orderBy('tgl_kedaluwarsa')
            ->get();

        $riwayatOpname = StockOpname::query()
            ->where('status', StatusOpname::Final)
            ->with('pengguna')
            ->withCount(['detail', 'detail as disesuaikan_count' => fn ($query) => $query->where('selisih', '!=', 0)])
            ->latest('id_opname')
            ->paginate(10, pageName: 'halaman_opname')
            ->withQueryString();

        $riwayatRetur = Retur::query()
            ->terlihatOleh($request->user())
            ->with(['batch.obat', 'supplier', 'pengaju'])
            ->latest('id_retur')
            ->paginate(10, pageName: 'halaman_retur')
            ->withQueryString();

        return view('stock-opname.index', compact('tab', 'draf', 'detailDraf', 'daftarBatch', 'riwayatOpname', 'riwayatRetur'));
    }

    /**
     * Menyimpan (atau menimpa) draf opname. Stok batch belum berubah.
     */
    public function store(SimpanStockOpnameRequest $request): RedirectResponse
    {
        $fisik = $request->validated('fisik');
        $stokSistem = Batch::query()->findMany(array_keys($fisik))->pluck('stok', 'id_batch');

        DB::transaction(function () use ($request, $fisik, $stokSistem): void {
            $draf = StockOpname::query()->firstOrNew(['status' => StatusOpname::Draf]);
            $draf->fill([
                'tanggal' => today(),
                'id_pengguna' => $request->user()->getKey(),
                'area' => $request->validated('area'),
            ])->save();

            $draf->detail()->delete();
            $draf->detail()->createMany(collect($fisik)->map(fn ($jumlah, $idBatch): array => [
                'id_batch' => $idBatch,
                'stok_sistem' => $stokSistem[$idBatch],
                'stok_fisik' => (int) $jumlah,
                'selisih' => (int) $jumlah - $stokSistem[$idBatch],
                'alasan' => ((int) $jumlah !== $stokSistem[$idBatch]) ? trim((string) $request->input("alasan.{$idBatch}")) : null,
            ])->values()->all());
        });

        return to_route('stock-opname.index')->with('success', 'Draf opname disimpan. Stok batch belum berubah sampai adjustment disimpan.');
    }

    /**
     * Finalisasi: selisih tiap batch ditambahkan ke stok saat ini, bukan ditimpa dengan stok fisik,
     * supaya penjualan yang terjadi setelah draf disimpan tidak ikut terhapus.
     */
    public function finalisasi(StockOpname $stockOpname): RedirectResponse
    {
        $jumlahDisesuaikan = DB::transaction(function () use ($stockOpname): int {
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($stockOpname->getKey());
            if ($opname->status !== StatusOpname::Draf) {
                throw ValidationException::withMessages(['opname' => 'Opname ini sudah difinalisasi.']);
            }

            $detail = $opname->detail()->where('selisih', '!=', 0)->get();
            $daftarBatch = Batch::query()->with('obat')->whereKey($detail->pluck('id_batch'))->lockForUpdate()->get()->keyBy('id_batch');

            foreach ($detail as $baris) {
                $batch = $daftarBatch[$baris->id_batch];
                $stokBaru = $batch->stok + $baris->selisih;
                if ($stokBaru < 0) {
                    throw ValidationException::withMessages(['opname' => "Stok {$batch->obat->nama_obat} batch {$batch->no_batch} tinggal {$batch->stok} unit, tidak cukup untuk selisih {$baris->selisih}. Simpan ulang draf."]);
                }
                $batch->update(['stok' => $stokBaru]);
            }

            $opname->update(['status' => StatusOpname::Final, 'tanggal' => today()]);

            return $detail->count();
        });

        return to_route('stock-opname.index')->with('success', "Adjustment stok tersimpan untuk {$jumlahDisesuaikan} batch.");
    }
}
