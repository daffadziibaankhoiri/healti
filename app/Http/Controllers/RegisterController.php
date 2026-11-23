<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->validated());
        $user->peran = Peran::Staff;
        $user->status = StatusAkun::Menunggu;
        $user->save();

        return redirect()->route('register.berhasil')->with('terdaftar', $user->only('nama', 'email'));
    }

    public function berhasil(): View|RedirectResponse
    {
        if (! session('terdaftar')) {
            return redirect()->route('register');
        }

        return view('auth.register-berhasil', ['akun' => session('terdaftar')]);
    }
}
