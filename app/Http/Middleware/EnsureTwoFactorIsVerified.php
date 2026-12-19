<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $account = $user
            ? User::query()->where('commander_id', $user->commander_id)->whereNull('universe_id')
                ->first(['id', 'two_factor_enabled_at', 'auth_session_version'])
            : null;

        if ($account && ! $account->two_factor_enabled_at && Auth::viaRemember()) {
            $request->session()->put('auth.session_version', $account->auth_session_version);
        }

        if ($account && (
            $request->session()->get('auth.session_version') !== $account->auth_session_version
            || ($account->two_factor_enabled_at
                && $request->session()->get('auth.two_factor_verified_at') !== $account->two_factor_enabled_at->timestamp)
        )) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('Please sign in again to continue.'));
        }

        return $next($request);
    }
}
