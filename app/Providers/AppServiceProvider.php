<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        Model::preventLazyLoading(!app()->isProduction());
        JsonResource::withoutWrapping();

        RateLimiter::for('public-api', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('admin-auth', function (Request $request): Limit {
            $identifier = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($identifier);
        });

        RateLimiter::for('admin-api', function (Request $request): Limit {
            $identifier = (string) ($request->user()?->id ?? $request->ip());

            return Limit::perMinute(180)->by($identifier);
        });
    }
}
