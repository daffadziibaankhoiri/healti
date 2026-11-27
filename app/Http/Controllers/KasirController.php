<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanTransaksiRequest;
use App\Models\Batch;
use App\Models\Obat;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kasir/Transaksi (UC06). Batch dipilih server dengan FEFO; batch kedaluwarsa tidak pernah dijual.
 */
class KasirController extends Controller
{
    public function index(Request $request): View
    {
        // shortcut: semua obat aktif dimuat lalu dicari di browser seperti prototipe; ganti ke pencarian server bila obat sudah ribuan.
        $daftarObat = Obat::query()
            ->untukPengguna($request->user())
            ->with([
                'kategori:id_kategori,nama_kategori',
                'batch' => fn ($query) => $query->where('stok', '>', 0)->orderBy('tgl_kedaluwarsa')->orderBy('id_batch'),
            ])
            ->orderBy('nama_obat')
            ->get();

        $transaksiBaru = session('transaksi_baru')
            ? Transaksi::query()->terlihatOleh($request->user())->with('detail.batch.obat')->find(session('transaksi_baru'))
            : null;

        return view('kasir.index', compact('daftarObat', 'transaksiBaru'));
    }

    /**
     * Disimpan atomik: batch dikunci (`lockForUpdate`) supaya dua kasir tidak menjual stok yang sama,
     * lalu stok dikurangi sesuai alokasi FEFO. Stok tidak pernah negatif karena alokasi dibatasi stok batch.
     */
    public function store(SimpanTransaksiRequest $request): RedirectResponse
    {
        $items = collect($request->validated('items'))->map(fn ($jumlah): int => (int) $jumlah);

        $transaksi = DB::transaction(function () use ($request, $items): Transaksi {
            $obat = Obat::query()->whereKey($items->keys())->get()->keyBy('id_obat');
            $batchPerObat = Batch::query()->whereIn('id_obat', $items->keys())->layakJual()->lockForUpdate()->get()->groupBy('id_obat');

            $baris = [];
            foreach ($items as $idObat => $jumlah) {
                $layak = $batchPerObat->get($idObat, collect());
                $alokasi = Batch::alokasiFefo($layak, $jumlah);
                if ($alokasi === null) {
                    throw ValidationException::withMessages(['items' => $this->pesanTolak($obat[$idObat], $layak->sum('stok'), $jumlah)]);
                }
                foreach ($alokasi as ['batch' => $batch, 'jumlah' => $ambil]) {
                    $batch->decrement('stok', $ambil);
                    // HPP per baris = harga beli batch yang benar-benar keluar, supaya laba FEFO akurat.
                    $baris[] = ['id_batch' => $batch->id_batch, 'jumlah' => $ambil, 'harga' => $obat[$idObat]->harga_jual, 'harga_pokok' => $batch->harga_beli];
                }
            }

            $total = $items->map(fn (int $jumlah, int $idObat): float => $jumlah * (float) $obat[$idObat]->harga_jual)->sum();
            $transaksi = Transaksi::query()->create([
                // Nomor sementara yang pasti unik, lalu diganti nomor urut dari id (unik karena id unik).
                'no_transaksi' => 'TMP-'.Str::ulid(),
                'tanggal' => now(),
                'id_pengguna' => $request->user()->getKey(),
                'total' => $total,
                'bayar' => $request->validated('bayar'),
                'kembalian' => (float) $request->validated('bayar') - $total,
            ]);
            $transaksi->update(['no_transaksi' => 'TRX-'.now()->format('Ymd').'-'.str_pad((string) $transaksi->getKey(), 5, '0', STR_PAD_LEFT)]);
            $transaksi->detail()->createMany($baris);

            return $transaksi;
        });

        return to_route('kasir.index')->with('transaksi_baru', $transaksi->getKey());
    }

    public function struk(Request $request, Transaksi $transaksi): View
    {
        $lebar = $request->query('lebar') === '58' ? 58 : 80;

        return view('kasir.struk', [
            'transaksi' => $transaksi->load(['pengguna', 'detail.batch.obat']),
            'lebar' => $lebar,
        ]);
    }

    private function pesanTolak(Obat $obat, int $stokLayak, int $diminta): string
    {
        $adaKedaluwarsa = $obat->batch()->where('stok', '>', 0)->whereDate('tgl_kedaluwarsa', '<', today())->exists();

        return match (true) {
            $stokLayak === 0 && $adaKedaluwarsa => "{$obat->nama_obat} tidak dapat dijual: seluruh batch berstok sudah kedaluwarsa.",
            $stokLayak === 0 => "Stok {$obat->nama_obat} habis.",
            default => "Stok {$obat->nama_obat} tidak cukup: tersedia {$stokLayak} (batch belum kedaluwarsa), diminta {$diminta}.",
        };
    }
}
