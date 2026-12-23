<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ServerLocationLookup
{
    /**
     * @return array{location: ?string, timezone: ?string}|null
     */
    public function details(): ?array
    {
        if (! config('services.ip_geolocation.enabled', true)) {
            return null;
        }

        return Cache::remember('server-ip-location-v3', now()->addDay(), function (): ?array {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(3)->withoutRedirecting()
                    ->get('https://ipwho.is/', ['fields' => 'success,city,region,country,timezone']);

                if (! $response->successful() || $response->json('success') !== true) {
                    return null;
                }

                $parts = collect(['city', 'region', 'country'])
                    ->map(fn (string $field): mixed => $response->json($field))
                    ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
                    ->unique()
                    ->values();

                $location = $parts->isEmpty() ? null : $parts->implode(', ');
                $timezone = $response->json('timezone.id');

                return [
                    'location' => $location,
                    'timezone' => is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : null,
                ];
            } catch (ConnectionException) {
                return null;
            }
        });
    }
}
