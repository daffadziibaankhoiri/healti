<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanObatRequest;
use App\Models\Batch;
use App\Models\Kategori;
use App\Models\Obat;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manajemen Obat (UC04). Halaman yang menampilkan obat memuatnya lewat scope `untukPengguna`
 * agar HPP tidak terbawa ke view non-Owner. Detail batch tampil sebagai baris expand di daftar.
 * Hapus = nonaktifkan (soft delete).
 */
class ObatController extends Controller
{
    /**
     * Opsi filter status: status FEFO seperti prototipe medika, plus obat yang dinonaktifkan.
     */
    public const STATUS = [
        Batch::FEFO_AMAN => 'Aman',
        Batch::FEFO_SEGERA => 'Segera Kadaluwarsa',
        Batch::FEFO_KEDALUWARSA => 'Kadaluwarsa',
        'nonaktif' => 'Nonaktif',
    ];

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $idKategori = (int) $request->query('kategori');
        $status = array_key_exists((string) $request->query('status'), self::STATUS) ? (string) $request->query('status') : '';

        $daftarObat = Obat::query()
            ->untukPengguna($request->user())
            ->with([
                'kategori:id_kategori,nama_kategori',
                'batch' => fn ($query) => $query->orderBy('tgl_kedaluwarsa')->orderBy('id_batch'),
            ])
            ->withSum('batch as total_stok', 'stok')
            ->when($status === 'nonaktif', fn ($query) => $query->onlyTrashed())
            ->when($status !== '' && $status !== 'nonaktif', fn ($query) => $query->berstatusFefo($status))
            ->when($idKategori > 0, fn ($query) => $query->where('id_kategori', $idKategori))
            ->when($cari !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nama_obat', 'like', "%{$cari}%")
                ->orWhere('sku', 'like', "%{$cari}%")
                ->orWhereHas('kategori', fn ($query) => $query->where('nama_kategori', 'like', "%{$cari}%"))))
            ->orderBy('nama_obat')
            ->paginate(5)
            ->withQueryString();

        return view('obat.index', [
            'daftarObat' => $daftarObat,
            'daftarKategori' => $this->daftarKategori(),
            // Pilihan untuk pop-up Terima Barang Masuk.
            'pilihanObat' => Obat::query()->orderBy('nama_obat')->get(['id_obat', 'nama_obat', 'sku']),
            'pilihanSupplier' => Supplier::query()->orderBy('nama')->get(['id_supplier', 'nama']),
            'cari' => $cari,
            'idKategori' => $idKategori,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('obat.form', ['obat' => new Obat, 'daftarKategori' => $this->daftarKategori()]);
    }

    public function store(SimpanObatRequest $request): RedirectResponse
    {
        // shortcut: obat dari non-Owner disimpan dengan HPP 0; Fase 5 (barang masuk) mengisinya dari harga beli batch.
        $obat = Obat::query()->create(['harga_pokok' => 0, ...$request->validated()]);

        return to_route('obat.index')->with('success', "Obat {$obat->nama_obat} ditambahkan.");
    }

    public function edit(Request $request, int $obat): View
    {
        return view('obat.form', ['obat' => $this->cariObat($request, $obat), 'daftarKategori' => $this->daftarKategori()]);
    }

    public function update(SimpanObatRequest $request, Obat $obat): RedirectResponse
    {
        $obat->update($request->validated());

        return to_route('obat.index')->with('success', "Obat {$obat->nama_obat} diperbarui.");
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
