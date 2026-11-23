<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Http\Requests\SimpanAkunRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola Akun (khusus Owner, dijaga middleware `can:akun`).
 * Akun Owner dan akun sendiri tidak bisa diubah dari halaman ini.
 */
class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $status = StatusAkun::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('cari'));

        $daftarAkun = User::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($cari !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")))
            ->orderByRaw("status = 'menunggu' desc")
            ->orderBy('nama')
            ->get();

        return view('akun.index', [
            'daftarAkun' => $daftarAkun,
            'totalAkun' => User::query()->count(),
            'status' => $status,
            'cari' => $cari,
        ]);
    }

    public function store(SimpanAkunRequest $request): RedirectResponse
    {
        $akun = new User($request->safe()->except('peran'));
        $akun->peran = Peran::from($request->validated('peran'));
        $akun->status = StatusAkun::Aktif;
        $akun->disetujui_oleh = $request->user()->getKey();
        $akun->save();

        return back()->with('success', "Akun {$akun->nama} dibuat dan berstatus aktif.");
    }

    public function setujui(Request $request, User $akun): RedirectResponse
    {
        abort_unless($akun->status === StatusAkun::Menunggu, 403);
        $akun->peran = $this->validasiPeran($request);
        $akun->status = StatusAkun::Aktif;
        $akun->disetujui_oleh = $request->user()->getKey();
        $akun->save();

        return back()->with('success', "Akun {$akun->nama} disetujui sebagai {$akun->peran->label()}.");
    }

    public function tolak(User $akun): RedirectResponse
    {
        abort_unless($akun->status === StatusAkun::Menunggu, 403);
        $akun->delete();

        return back()->with('success', "Permintaan akun {$akun->nama} ditolak dan datanya dihapus.");
    }

    public function ubahPeran(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanBisaDiubah($request, $akun);
        $akun->peran = $this->validasiPeran($request);
        $akun->save();

        return back()->with('success', "Peran {$akun->nama} diubah menjadi {$akun->peran->label()}.");
    }

    public function ubahStatus(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanBisaDiubah($request, $akun);
        abort_if($akun->status === StatusAkun::Menunggu, 403);

        $akun->status = $akun->status === StatusAkun::Aktif ? StatusAkun::Nonaktif : StatusAkun::Aktif;
        $akun->save();

        return back()->with('success', $akun->status === StatusAkun::Aktif
            ? "Akun {$akun->nama} diaktifkan kembali."
            : "Akun {$akun->nama} dinonaktifkan.");
    }

    public function resetPassword(Request $request, User $akun): RedirectResponse
    {
        $this->pastikanBisaDiubah($request, $akun);
        $request->validate(
            ['password' => ['required', 'string', 'min:8', 'confirmed']],
            [
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak sama dengan password.',
            ],
        );

        $akun->password = $request->input('password');
        $akun->save();

        return back()->with('success', "Password {$akun->nama} berhasil direset.");
    }

    private function pastikanBisaDiubah(Request $request, User $akun): void
    {
        abort_if($akun->isOwner() || $akun->is($request->user()), 403);
    }

    private function validasiPeran(Request $request): Peran
    {
        $request->validate([
            'peran' => ['required', Rule::in(array_map(fn (Peran $peran): string => $peran->value, Peran::bisaDiberikan()))],
        ]);

        return Peran::from($request->input('peran'));
    }
}
