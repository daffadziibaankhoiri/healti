<?php

use App\Http\Middleware\BersihkanInputHtml;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\TambahHeaderKeamanan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Port app hanya terbuka ke 127.0.0.1, jadi satu-satunya pengirim adalah reverse proxy VPS.
        $middleware->trustProxies(at: '*');
        $middleware->append(TambahHeaderKeamanan::class);
        $middleware->alias(['akun.aktif' => PastikanAkunAktif::class]);
        $middleware->web(append: [BersihkanInputHtml::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
