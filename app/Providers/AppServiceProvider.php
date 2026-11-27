<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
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
        // Relasi yang lupa di-eager-load (N+1) langsung error di lokal dan test, bukan diam-diam lambat di produksi.
        Model::preventLazyLoading(! $this->app->isProduction());

        foreach (Peran::HAK as $hak) {
            Gate::define($hak, fn (User $user): bool => $user->status === StatusAkun::Aktif && $user->peran->bisa($hak));
        }

        // Batas kasar per IP untuk menahan penebakan ke banyak email sekaligus.
        // Penguncian 30 detik setelah 3 kali gagal per email ada di AuthController::store().
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip())
            ->response(fn () => back()
                ->withErrors(['email' => 'Terlalu banyak percobaan masuk dari perangkat ini. Coba lagi dalam 1 menit.'])
                ->onlyInput('email')));
    }
}
