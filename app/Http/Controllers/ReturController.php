<?php

namespace App\Http\Controllers;

use App\Enums\StatusRetur;
use App\Http\Requests\SimpanReturRequest;
use App\Models\Batch;
use App\Models\Retur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Retur ke Supplier (UC08): Diproses, lalu Diterima atau Ditolak oleh Owner.
 * Stok batch hanya berkurang saat retur diterima (keputusan 0.4).
 */
class ReturController extends Controller
{
    public function store(SimpanReturRequest $request): RedirectResponse
    {
        $batch = Batch::query()->findOrFail($request->integer('id_batch'));

        $retur = Retur::query()->create([
            ...$request->safe()->only(['id_batch', 'jumlah', 'alasan', 'catatan']),
            'id_supplier' => $batch->id_supplier,
            'id_pengguna' => $request->user()->getKey(),
        ]);

        return to_route('stock-opname.index', ['tab' => 'retur'])
            ->with('success', "Retur {$retur->nomor_retur} diajukan dan menunggu persetujuan Owner.");
    }

    public function setujui(Request $request, Retur $retur): RedirectResponse
    {
        $this->putuskan($request, $retur, StatusRetur::Diterima);

        return to_route('stock-opname.index', ['tab' => 'retur'])
            ->with('success', "Retur {$retur->nomor_retur} diterima. Stok batch dikurangi {$retur->jumlah} unit.");
    }

    public function tolak(Request $request, Retur $retur): RedirectResponse
    {
        $this->putuskan($request, $retur, StatusRetur::Ditolak);

        return to_route('stock-opname.index', ['tab' => 'retur'])
            ->with('success', "Retur {$retur->nomor_retur} ditolak. Stok batch tidak berubah.");
    }

    /**
     * Stok dicek lagi saat disetujui karena batch bisa sudah terjual sejak retur diajukan.
     */
    private function putuskan(Request $request, Retur $retur, StatusRetur $status): void
    {
        DB::transaction(function () use ($request, $retur, $status): void {
            $terkunci = Retur::query()->lockForUpdate()->findOrFail($retur->getKey());
            if ($terkunci->status !== StatusRetur::Diproses) {
                throw ValidationException::withMessages(['retur' => "Retur {$retur->nomor_retur} sudah diputuskan."]);
            }

            if ($status === StatusRetur::Diterima) {
                $batch = Batch::query()->lockForUpdate()->findOrFail($terkunci->id_batch);
                if ($batch->stok < $terkunci->jumlah) {
                    throw ValidationException::withMessages(['retur' => "Stok batch {$batch->no_batch} tinggal {$batch->stok} unit, kurang dari jumlah retur {$terkunci->jumlah}."]);
                }
                $batch->decrement('stok', $terkunci->jumlah);
            }

            $terkunci->status = $status;
            $terkunci->disetujui_oleh = $request->user()->getKey();
            $terkunci->diputuskan_pada = now();
            $terkunci->save();
        });
    }
}
