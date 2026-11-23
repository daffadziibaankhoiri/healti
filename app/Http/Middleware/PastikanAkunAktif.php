<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token JWT tetap sah sampai kedaluwarsa, jadi status akun dicek di setiap request:
 * akun yang dinonaktifkan Owner langsung dikeluarkan.
 */
class PastikanAkunAktif
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pesan = $request->user()?->status->pesanDitolak();

        if ($pesan) {
            Auth::logout();

            return redirect()->route('login')
                ->withErrors(['email' => $pesan])
                ->withoutCookie(AuthController::COOKIE_TOKEN);
        }

        return $next($request);
    }
}
