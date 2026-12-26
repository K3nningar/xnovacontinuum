<?php

declare(strict_types=1);

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Applies the HandleInertiaRequests HTTP middleware.
 */

namespace App\Http\Middleware;

use App\Models\Faction;
use App\Services\AdminAccess;
use App\Services\ArtifactExcavation;
use App\Services\Changelog;
use App\Services\FactionCatalog;
use App\Services\GameModules;
use App\Services\MerchantAccess;
use App\Services\PlanetEconomy;
use App\Services\PublicAvatarUrl;
use App\Services\SiteBranding;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * Provides the current published game version for authenticated Inertia visits.
     */
    public function __construct(private Changelog $changelog) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Applies a supported locale cookie; unsupported or missing values use the configured application locale.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('xnova_locale') ?? $request->cookie('xnova.locale');

        app()->setLocale(in_array($locale, ['fr', 'en', 'de', 'es', 'it'], true) ? $locale : config('app.locale'));

        $response = parent::handle($request, $next);

        if (! $request->routeIs(...config('seo.indexable_routes')) && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }

    /**
     * Delegates asset version selection to the parent Inertia middleware.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * Shares the safe user projection, locale, deferred flash/version values, and request-specific Ziggy data.
     * Sensitive auth fields are excluded; the game version is resolved only for authenticated requests.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $authenticatedUser = $request->user();
        $commanderAccount = $authenticatedUser?->universe_id !== null
            ? $authenticatedUser->account
            : $authenticatedUser;
        $faction = match (true) {
            $authenticatedUser?->universe_id === null || ! app(GameModules::class)->enabled('factions', $authenticatedUser->universe_id) => null,
            default => Faction::query()->where('universe_id', $authenticatedUser->universe_id)
                ->where('key', $authenticatedUser->faction_key ?? '0')->first(['key', 'name'])?->only('key', 'name')
                ?? (($authenticatedUser->faction_key ?? '0') === '0' ? ['key' => '0', 'name' => 'Faction 0'] : null),
        };

        return [
            ...parent::share($request),
            'usesHud' => ! $request->routeIs('home', 'changelog', 'login', 'register'),
            'seo' => fn () => $request->routeIs(...config('seo.indexable_routes')) ? [
                'canonical' => rtrim(config('app.url'), '/').route($request->route()->getName(), absolute: false),
                'title' => $request->routeIs('home')
                    ? str_replace('XNova Continuum', app(SiteBranding::class)->title(), __('meta.home.title'))
                    : __('meta.'.$request->route()->getName().'.title'),
                'description' => __('meta.'.$request->route()->getName().'.description'),
            ] : null,
            'auth' => [
                'twoFactorChallenge' => (bool) $request->session()->get('auth.two_factor_challenge', false),
                'user' => $request->user() ? [
                    ...$request->user()->only('id', 'name', 'email', 'universe_id', 'alliance_id', 'avatar_path'),
                    'admin_level' => app(AdminAccess::class)->highestLevel($request->user()),
                    'admin_global' => app(AdminAccess::class)->isGlobal($request->user(), 3),
                    'admin_universe_ids' => app(AdminAccess::class)->staffUniverses($request->user())->values(),
                    'avatar_url' => $commanderAccount?->avatar_path ? app(PublicAvatarUrl::class)->for($request, $commanderAccount->avatar_path) : null,
                    'faction' => $faction,
                ] : null,
            ],
            'locale' => app()->getLocale(),
            'siteTitle' => fn (): string => app(SiteBranding::class)->title(),
            'siteSubtitle' => fn (): string => app(SiteBranding::class)->subtitle(),
            'currentUniverseName' => fn (): ?string => $authenticatedUser?->universe?->name,
            'merchantAvailable' => fn () => $request->user() && app(MerchantAccess::class)->available($request->user()),
            'factionsEnabled' => fn () => app(GameModules::class)->enabled('factions', $request->user()?->universe_id),
            'enabledExtensions' => fn () => collect(GameModules::EXTENSIONS)->filter(fn (string $extension): bool => app(GameModules::class)->extensionEnabled($extension, $request->user()?->universe_id))->values()->all(),
            'artifactMenuAvailable' => fn (): bool => $authenticatedUser !== null
                && $authenticatedUser->universe_id !== null
                && app(GameModules::class)->extensionEnabled('world_of_wonders', $authenticatedUser->universe_id)
                && app(ArtifactExcavation::class)->hasExcavator($authenticatedUser),
            'factionSettings' => fn () => $request->user() ? app(FactionCatalog::class)->settings($request->user()) : [],
            'energyByPlanet' => fn (): array => ! $authenticatedUser || ! $authenticatedUser->universe_id
                ? []
                : $authenticatedUser->planets()->where('universe_id', $authenticatedUser->universe_id)
                    ->whereNull('destroyed_at')->get(['id', 'universe_id', 'galaxy', 'system', 'position', 'metal_mine_level', 'crystal_mine_level', 'deuterium_synthesizer_level', 'solar_plant_level', 'fusion_plant_level', 'metal_mine_activity', 'crystal_mine_activity', 'deuterium_synthesizer_activity', 'solar_plant_activity', 'fusion_plant_activity', 'unit_212'])
                    ->mapWithKeys(fn ($planet): array => [$planet->id => app(PlanetEconomy::class)->energyBalance($planet)['balance']])->all(),
            'gameVersion' => fn () => $request->user() ? $this->changelog->currentVersion() : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'url' => $request->getSchemeAndHttpHost(),
                'location' => $request->getSchemeAndHttpHost().$request->getRequestUri(),
            ],
        ];
    }
}
