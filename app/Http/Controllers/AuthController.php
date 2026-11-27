<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Login memakai JWT (guard `web` driver `jwt`). Token disimpan di cookie HttpOnly `token`;
 * session tetap dipakai untuk CSRF dan pesan flash.
 */
class AuthController extends Controller
{
    public const COOKIE_TOKEN = 'token';

    public const MAKS_GAGAL = 3;

    public const JEDA_DETIK = 30;

    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Setelah MAKS_GAGAL kali salah password untuk email + IP yang sama, login dikunci JEDA_DETIK detik.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $kunciGagal = 'login-gagal:'.mb_strtolower($request->validated('email')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunciGagal, self::MAKS_GAGAL)) {
            return $this->tolakTerkunci($kunciGagal);
        }

        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($kunciGagal, self::JEDA_DETIK);

            return RateLimiter::tooManyAttempts($kunciGagal, self::MAKS_GAGAL)
                ? $this->tolakTerkunci($kunciGagal)
                : $this->tolak('Email atau password salah. Silakan periksa kembali data Anda.');
        }

        RateLimiter::clear($kunciGagal);

        if ($pesan = $user->status->pesanDitolak()) {
            return $this->tolak($pesan);
        }

        $token = Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->withCookie(self::cookieToken($token));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withoutCookie(self::COOKIE_TOKEN);
    }

    public static function cookieToken(string $token): \Symfony\Component\HttpFoundation\Cookie
    {
        return Cookie::make(
            self::COOKIE_TOKEN,
            $token,
            config('jwt.ttl'),
            secure: config('session.secure'),
            httpOnly: true,
            sameSite: 'lax',
        );
    }

    private function tolakTerkunci(string $kunciGagal): RedirectResponse
    {
        return $this->tolak('Terlalu banyak percobaan gagal. Coba lagi dalam '.RateLimiter::availableIn($kunciGagal).' detik.');
    }

    private function tolak(string $pesan): RedirectResponse
    {
        return back()->withErrors(['email' => $pesan])->onlyInput('email');
    }
}
