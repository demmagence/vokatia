<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureModels();
        $this->configureDates();
        $this->configureRateLimiters();
        $this->configurePasswords();
        $this->configureViews();
    }

    /**
     * Menyuntikkan jumlah notifikasi belum dibaca ke layout (satu query COUNT per halaman).
     */
    private function configureViews(): void
    {
        View::composer(['components.layouts.student', 'components.layouts.dashboard'], function ($view) {
            $view->with('unreadCount', auth()->user()?->unreadNotifications()->count() ?? 0);
        });
    }

    /**
     * Mode ketat Eloquent di luar produksi: lazy loading (penyebab N+1 Query)
     * langsung melempar exception sehingga terdeteksi sejak tahap pengembangan.
     */
    private function configureModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }

    /**
     * Seluruh tanggal memakai CarbonImmutable (bebas efek samping mutasi)
     * dan berbahasa Indonesia (mis. "Senin, 14 Oktober 2026").
     */
    private function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
        CarbonImmutable::setLocale(config('app.locale'));
    }

    /**
     * Pembatas laju request untuk endpoint sensitif.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('demo-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('attendance', fn (Request $request) => Limit::perMinute(6)->by($request->user()?->id ?: $request->ip()));
    }

    /**
     * Aturan kata sandi minimal untuk pembuatan akun oleh Admin.
     */
    private function configurePasswords(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
