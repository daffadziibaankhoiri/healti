<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanBarangMasukRequest;
use App\Models\Obat;
use App\Models\Pembelian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Terima Barang Masuk (UC05). Pop-up-nya ada di halaman Manajemen Obat.
 */
class BarangMasukController extends Controller
{
    /**
     * Header pembelian, detail pembelian, dan batch disimpan dalam satu transaksi.
     * HPP obat ikut diperbarui ke harga beli batch terakhir yang diterima.
     */
    public function store(SimpanBarangMasukRequest $request): RedirectResponse
    {
        $items = collect($request->validated('items'))->values();

        $pembelian = DB::transaction(function () use ($request, $items): Pembelian {
            $pembelian = Pembelian::query()->create([
                ...$request->safe()->only(['id_supplier', 'no_faktur', 'tanggal']),
                'id_pengguna' => $request->user()->getKey(),
                'total' => $items->sum(fn (array $item): float => $item['jumlah'] * $item['harga_beli']),
            ]);

            foreach ($items as $item) {
                $pembelian->detail()->create(Arr::only($item, ['id_obat', 'jumlah', 'harga_beli']));
                $pembelian->batch()->create([
                    'id_obat' => $item['id_obat'],
                    'id_supplier' => $pembelian->id_supplier,
                    'no_batch' => trim($item['no_batch']),
                    'tgl_masuk' => $pembelian->tanggal,
                    'tgl_kedaluwarsa' => $item['tgl_kedaluwarsa'],
                    'harga_beli' => $item['harga_beli'],
                    'stok_awal' => $item['jumlah'],
                    'stok' => $item['jumlah'],
                ]);
                Obat::query()->whereKey($item['id_obat'])->update(['harga_pokok' => $item['harga_beli']]);
            }

            return $pembelian;
        });

        return back()->with('success', "Faktur {$pembelian->no_faktur} diterima: {$items->count()} batch, {$items->sum('jumlah')} unit.");
    }
}
