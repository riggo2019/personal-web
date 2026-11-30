<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            $appUrl = config('app.url');
            if ($appUrl && !str_contains($appUrl, 'localhost')) {
                URL::forceRootUrl($appUrl);
            } elseif ($vercelProdHost = env('VERCEL_PROJECT_PRODUCTION_URL')) {
                URL::forceRootUrl('https://' . ltrim($vercelProdHost, 'https://'));
            }

            URL::forceScheme('https');
        }
    }
}
