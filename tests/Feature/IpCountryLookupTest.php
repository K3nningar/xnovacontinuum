<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\IpCountryLookup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IpCountryLookupTest extends TestCase
{
    public function test_it_uses_the_country_of_the_given_public_ip_and_caches_it(): void
    {
        Http::fake(['ipwho.is/*' => Http::response(['success' => true, 'country_code' => 'US'])]);
        $lookup = app(IpCountryLookup::class);

        $this->assertSame('US', $lookup->countryFor('8.8.8.8'));
        $this->assertSame('US', $lookup->countryFor('8.8.8.8'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://ipwho.is/8.8.8.8?fields=success%2Ccountry_code');
    }

    public function test_it_does_not_send_private_reserved_or_invalid_addresses(): void
    {
        Http::fake();
        $lookup = app(IpCountryLookup::class);

        foreach ([null, 'invalid', '127.0.0.1', '10.0.0.1', '192.0.2.1', '::1', '2001:db8::1'] as $ip) {
            $this->assertNull($lookup->countryFor($ip));
        }
        Http::assertNothingSent();
    }

    public function test_it_looks_up_public_ipv6_addresses(): void
    {
        Http::fake(['ipwho.is/*' => Http::response(['success' => true, 'country_code' => 'FR'])]);

        $this->assertSame('FR', app(IpCountryLookup::class)->countryFor('2001:4860:4860::8888'));
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://ipwho.is/2001%3A4860%3A4860%3A%3A8888?'));
    }

    public function test_it_handles_and_temporarily_caches_service_failures(): void
    {
        $this->travelTo(now()->startOfSecond());
        Http::fake(['ipwho.is/*' => Http::sequence()
            ->pushFailedConnection()
            ->push(['success' => true, 'country_code' => 'CA'])]);
        $lookup = app(IpCountryLookup::class);

        $this->assertNull($lookup->countryFor('8.8.8.8'));
        $this->assertNull($lookup->countryFor('8.8.8.8'));
        Http::assertSentCount(1);
        $this->travel(6)->minutes();
        $this->assertSame('CA', $lookup->countryFor('8.8.8.8'));
        Http::assertSentCount(2);
    }

    public function test_it_rejects_unsuccessful_or_invalid_responses(): void
    {
        Http::fake(['ipwho.is/*' => Http::sequence()
            ->push(['success' => false, 'country_code' => 'US'])
            ->push(['success' => true, 'country_code' => 'invalid'])
            ->push(['success' => true, 'country_code' => 'FR'], 500)]);
        $lookup = app(IpCountryLookup::class);

        foreach (['8.8.8.8', '8.8.4.4', '1.1.1.1'] as $ip) {
            $this->assertNull($lookup->countryFor($ip));
        }
        Http::assertSentCount(3);
    }

    public function test_it_does_not_send_an_ip_when_disabled(): void
    {
        config(['services.ip_geolocation.enabled' => false]);
        Cache::put('ip-country:'.hash('sha256', '8.8.8.8'), ['country' => 'US'], now()->addDay());
        Http::fake();

        $this->assertNull(app(IpCountryLookup::class)->countryFor('8.8.8.8'));
        Http::assertNothingSent();
    }
}
