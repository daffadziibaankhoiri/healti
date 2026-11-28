<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPengaturanRequest;
use App\Models\PengaturanNotifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pengaturan notifikasi kedaluwarsa (UC09), hanya Owner dan Apoteker.
 */
class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('pengaturan.index', ['pengaturan' => PengaturanNotifikasi::saatIni()]);
    }

    public function update(SimpanPengaturanRequest $request): RedirectResponse
    {
        PengaturanNotifikasi::saatIni()->fill([...$request->validated(), 'aktif' => $request->boolean('aktif')])->save();

        return back()->with('success', 'Pengaturan notifikasi disimpan.');
    }
}
