<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manajemen Supplier dan Riwayat Restock (UC07). Tambah/ubah/hapus dijaga `can:kelola-master`.
 */
class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        return view('supplier.index', [
            'daftarSupplier' => Supplier::query()
                ->withCount('pembelian')
                ->withMax('pembelian as restock_terakhir', 'tanggal')
                ->when($cari !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kontak', 'like', "%{$cari}%")))
                ->orderBy('nama')
                ->get(),
            'cari' => $cari,
        ]);
    }

    /**
     * Riwayat Restock: daftar pembelian dari supplier ini, terbaru dulu.
     */
    public function show(Supplier $supplier): View
    {
        return view('supplier.show', [
            'supplier' => $supplier,
            'daftarPembelian' => $supplier->pembelian()
                ->with('pengguna:id_pengguna,nama')
                ->withCount('detail')
                ->withSum('detail as jumlah_item', 'jumlah')
                ->latest('tanggal')
                ->latest('id_pembelian')
                ->paginate(10),
        ]);
    }

    public function store(SimpanSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());

        return back()->with('success', "Supplier {$supplier->nama} ditambahkan.");
    }

    public function update(SimpanSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return back()->with('success', "Supplier {$supplier->nama} diperbarui.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->pembelian()->exists() || $supplier->batch()->exists() || $supplier->retur()->exists()) {
            return back()->with('error', "Supplier {$supplier->nama} sudah punya riwayat pembelian atau batch, jadi tidak bisa dihapus.");
        }

        $supplier->delete();

        return back()->with('success', "Supplier {$supplier->nama} dihapus.");
    }
}
