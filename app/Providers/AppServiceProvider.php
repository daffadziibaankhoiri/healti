<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Peran::HAK as $hak) {
            Gate::define($hak, fn (User $user): bool => $user->status === StatusAkun::Aktif && $user->peran->bisa($hak));
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip())
            ->response(fn () => back()
                ->withErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.'])
                ->onlyInput('email')));
    }
}
