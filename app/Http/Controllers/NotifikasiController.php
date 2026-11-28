<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Notifikasi dalam aplikasi (UC10). Status baca berlaku untuk semua pengguna apotek.
 */
class NotifikasiController extends Controller
{
    public function index(): View
    {
        return view('notifikasi.index', [
            'daftarNotifikasi' => Notifikasi::query()->with('batch.obat')->latest('tanggal')->latest('id_notifikasi')->paginate(15),
        ]);
    }

    public function baca(Notifikasi $notifikasi): RedirectResponse
    {
        $notifikasi->update(['status_baca' => true]);

        return back();
    }

    public function bacaSemua(): RedirectResponse
    {
        Notifikasi::query()->where('status_baca', false)->update(['status_baca' => true]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
