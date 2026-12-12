<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Hosts terminate HTTPS before the app, so build https links (logo, css, redirects).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
