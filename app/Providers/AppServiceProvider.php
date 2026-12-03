<?php

namespace App\Providers;

use App\Licensing\LicenseTypeFactory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LicenseTypeFactory::class, fn (): LicenseTypeFactory => new LicenseTypeFactory(
            (int) config('licensing.subscription_grace_days', 0),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
