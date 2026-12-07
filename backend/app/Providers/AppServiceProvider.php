<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $identifier = strtolower((string) $request->input('identifier', ''));

            return [
                Limit::perMinutes(15, 20)->by($identifier.'|'.$request->ip()),
                Limit::perMinutes(15, 60)->by((string) $request->ip()),
            ];
        });
    }
}
