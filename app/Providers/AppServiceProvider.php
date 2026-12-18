<?php

declare(strict_types=1);

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.5.0-alpha
 * Revision : 34ddc84
 * Description : Provides application functionality for AppServiceProvider.
 */

namespace App\Providers;

use App\Services\AdminAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AdminAccess::class);
    }

    /**
     * Defines named request limits, keying unauthenticated flows by IP and game actions by player identity.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function ($request) {
            if ((bool) $request->session()->get('auth.two_factor_challenge', false)) {
                $accountId = (string) $request->session()->get('auth.two_factor_user_id');

                return [
                    Limit::perMinute(5)->by('two-factor:'.$accountId.'|'.$request->ip()),
                    Limit::perHour(5)->by('two-factor-account:'.$accountId),
                ];
            }

            return Limit::perMinute(5)->by('login:'.strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('registration', fn ($request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('account-universe-select', fn ($request) => Limit::perMinute(30)->by(
            ($request->user()?->commander_id ?? (string) $request->user()?->getAuthIdentifier()).'|'.$request->ip(),
        ));
        RateLimiter::for('universe-join', fn ($request) => Limit::perHour(5)->by((string) $request->user()?->getAuthIdentifier()));
        RateLimiter::for('game-action', fn ($request) => Limit::perMinute(30)->by((string) $request->user()?->getAuthIdentifier()));
        RateLimiter::for('admin-announcement', fn ($request) => Limit::perHour(5)->by((string) $request->user()?->getAuthIdentifier()));
        RateLimiter::for('multi-account-declaration', fn ($request) => Limit::perHour(5)->by((string) $request->user()?->getAuthIdentifier()));
    }
}
