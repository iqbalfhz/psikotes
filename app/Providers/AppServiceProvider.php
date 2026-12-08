<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Requests per minute per IP on the take and result routes of every test. */
    private const TEST_REQUESTS_PER_MINUTE = 60;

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
        RateLimiter::for('tes', fn (Request $request): Limit => Limit::perMinute(self::TEST_REQUESTS_PER_MINUTE)->by($request->ip()));

        // Links, canonical tags and the sitemap must not follow a spoofed Host or proto header.
        if (app()->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME));
        }
    }
}
