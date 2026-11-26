<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanObatRequest;
use App\Models\Kategori;
use App\Models\Obat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manajemen Obat (UC04). Halaman yang menampilkan obat memuatnya lewat scope `untukPengguna`
 * agar HPP tidak terbawa ke view non-Owner. Hapus = nonaktifkan (soft delete).
 */
class ObatController extends Controller
{
    public const STATUS = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua'];

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $idKategori = (int) $request->query('kategori');
        $status = array_key_exists((string) $request->query('status'), self::STATUS) ? $request->query('status') : 'aktif';

        $daftarObat = Obat::query()
            ->untukPengguna($request->user())
            ->with('kategori:id_kategori,nama_kategori')
            ->withSum('batch as total_stok', 'stok')
            ->when($status === 'nonaktif', fn ($query) => $query->onlyTrashed())
            ->when($status === 'semua', fn ($query) => $query->withTrashed())
            ->when($idKategori > 0, fn ($query) => $query->where('id_kategori', $idKategori))
            ->when($cari !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nama_obat', 'like', "%{$cari}%")
                ->orWhere('sku', 'like', "%{$cari}%")))
            ->orderBy('nama_obat')
            ->paginate(10)
            ->withQueryString();

        return view('obat.index', [
            'daftarObat' => $daftarObat,
            'daftarKategori' => $this->daftarKategori(),
            'cari' => $cari,
            'idKategori' => $idKategori,
            'status' => $status,
        ]);
    }

    /**
     * Detail obat: batch diurutkan FEFO (kedaluwarsa paling dekat lebih dulu).
     */
    public function show(Request $request, int $obat): View
    {
        $obat = $this->cariObat($request, $obat);

        return view('obat.show', [
            'obat' => $obat,
            'daftarBatch' => $obat->batch()
                ->with('supplier:id_supplier,nama')
                ->orderBy('tgl_kedaluwarsa')
                ->orderBy('id_batch')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('obat.form', ['obat' => new Obat, 'daftarKategori' => $this->daftarKategori()]);
    }

    public function store(SimpanObatRequest $request): RedirectResponse
    {
        // shortcut: obat dari non-Owner disimpan dengan HPP 0 sampai Owner mengisinya; ganti bila HPP diambil otomatis dari harga beli batch.
        $obat = Obat::query()->create(['harga_pokok' => 0, ...$request->validated()]);

        return to_route('obat.show', $obat)->with('success', "Obat {$obat->nama_obat} ditambahkan.");
    }

    public function edit(Request $request, int $obat): View
    {
        return view('obat.form', ['obat' => $this->cariObat($request, $obat), 'daftarKategori' => $this->daftarKategori()]);
    }

    public function update(SimpanObatRequest $request, Obat $obat): RedirectResponse
    {
        $obat->update($request->validated());

        return to_route('obat.show', $obat)->with('success', "Obat {$obat->nama_obat} diperbarui.");
    }

    public function destroy(Obat $obat): RedirectResponse
    {
        $obat->delete();

        return back()->with('success', "Obat {$obat->nama_obat} dinonaktifkan. Riwayat batch dan transaksinya tetap tersimpan.");
    }

    public function pulihkan(Obat $obat): RedirectResponse
    {
        $obat->restore();

        return back()->with('success', "Obat {$obat->nama_obat} diaktifkan kembali.");
    }

    private function cariObat(Request $request, int $id): Obat
    {
        return Obat::query()->untukPengguna($request->user())->withTrashed()->with('kategori')->findOrFail($id);
    }

    /**
     * @return Collection<int, Kategori>
     */
    private function daftarKategori(): Collection
    {
        return Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']);
    }
}
