<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKategoriRequest;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kategori Obat (UC04). Semua peran bisa melihat; tambah/ubah/hapus dijaga `can:kelola-master`.
 */
class KategoriController extends Controller
{
    public function index(): View
    {
        return view('kategori.index', [
            'daftarKategori' => Kategori::query()->withCount('obat')->orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(SimpanKategoriRequest $request): RedirectResponse
    {
        $kategori = Kategori::query()->create($request->validated());

        return back()->with('success', "Kategori {$kategori->nama_kategori} ditambahkan.");
    }

    public function update(SimpanKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return back()->with('success', "Kategori {$kategori->nama_kategori} diperbarui.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        // Obat nonaktif tetap dihitung: FK obat -> kategori juga menolak penghapusan ini.
        $jumlahObat = $kategori->obat()->withTrashed()->count();
        if ($jumlahObat > 0) {
            return back()->with('error', "Kategori {$kategori->nama_kategori} masih dipakai {$jumlahObat} obat, jadi tidak bisa dihapus.");
        }

        $kategori->delete();

        return back()->with('success', "Kategori {$kategori->nama_kategori} dihapus.");
    }
}
