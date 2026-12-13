<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        // Vercel's PHP runtime can report Laravel's environment as "local"
        // while the public request is terminated over HTTPS. Trust the Vercel
        // runtime marker as well so URL generation (including Ziggy) is HTTPS.
        if (! $this->app->environment(['local', 'testing']) || env('VERCEL')) {
            URL::forceScheme('https');
        }
    }
}
