<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IpCountryLookup
{
    public function countryFor(?string $ip): ?string
    {
        if (! config('services.ip_geolocation.enabled', true)
            || $ip === null
            || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return null;
        }

        $cacheKey = 'ip-country:'.hash('sha256', $ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached['country'];
        }

        $country = null;
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(3)->withoutRedirecting()
                ->get('https://ipwho.is/'.rawurlencode($ip), ['fields' => 'success,country_code']);
            $code = $response->json('country_code');
            if ($response->successful() && $response->json('success') === true
                && is_string($code) && preg_match('/\A[A-Z]{2}\z/', $code) === 1) {
                $country = $code;
            }
        } catch (ConnectionException) {
        }

        Cache::put($cacheKey, ['country' => $country], $country === null ? now()->addMinutes(5) : now()->addDay());

        return $country;
    }
}
