<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Handles HTTP requests for AdminController operations.
 */

namespace App\Http\Controllers;

use App\Models\Faction;
use App\Models\Fleet;
use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use App\Services\AdminAccess;
use App\Services\CelestialNames;
use App\Services\IpCountryLookup;
use App\Services\PlanetEconomy;
use App\Services\ResearchService;
use App\Services\SiteBranding;
use App\Services\UnitProductionService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class AdminController extends Controller
{
    /**
     * Injects the canonical game catalogs and economy service used by audited administrative adjustments.
     */
    public function __construct(
        private PlanetEconomy $economy,
        private ResearchService $research,
        private UnitProductionService $production,
    ) {}

    /**
     * Renders aggregate administration overview and player selection data.
     */
    public function index(Request $request): Response
    {
        return $this->page($request, 'overview');
    }

    /**
     * Update the global game title displayed in the header.
     */
    public function updateBranding(Request $request, SiteBranding $branding): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'subtitle' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $branding, $data): void {
            $previous = ['title' => $branding->title(), 'subtitle' => $branding->subtitle()];
            $updated = ['title' => $data['title'], 'subtitle' => $data['subtitle'] ?? ''];
            $branding->update($updated['title'], $updated['subtitle']);
            $this->audit($request, 'site_branding_updated', null, null, [
                'before' => $previous, 'after' => $updated,
            ]);
        });

        return to_route('admin.index')->with('success', 'Titre du jeu mis à jour.');
    }

    /**
     * Renders the canonical building/research/unit/officer adjustment catalog.
     */
    public function elements(Request $request): Response
    {
        return $this->page($request, 'elements');
    }

    /**
     * Renders player and planet selection data for resource adjustments.
     */
    public function resources(Request $request): Response
    {
        return $this->page($request, 'resources');
    }

    /**
     * Renders all universes and their opening status for founder-level management.
     */
    public function universes(Request $request): Response
    {
        return $this->page($request, 'universes');
    }

    /**
     * Renders administrator role/suspension data and recent audit records.
     */
    public function roles(Request $request): Response
    {
        return $this->page($request, 'roles');
    }

    /**
     * Creates a new active universe using bounded game-world settings and records the operation in the admin audit log.
     */
    public function storeUniverse(Request $request, CelestialNames $celestialNames): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'min:2', 'max:80', 'unique:universes,slug'],
            'galaxies' => ['required', 'integer', 'between:1,9'],
            'systems_per_galaxy' => ['required', 'integer', 'between:1,499'],
            'economy_speed' => ['required', 'numeric', 'between:0.1,100'],
            'fleet_speed' => ['required', 'numeric', 'between:0.1,100'],
            'status' => ['sometimes', Rule::in(['active', 'closed'])],
        ]);

        DB::transaction(function () use ($request, $data, $celestialNames): void {
            $universe = Universe::query()->create([
                ...$data,
                'status' => $data['status'] ?? 'active',
            ]);
            $celestialNames->preGenerate($universe);
            $this->audit($request, 'universe_created', null, null, [
                'universe_id' => $universe->id,
                'name' => $universe->name,
                'slug' => $universe->slug,
                'galaxies' => $universe->galaxies,
                'systems_per_galaxy' => $universe->systems_per_galaxy,
                'named_systems' => DB::table('universe_system_names')->where('universe_id', $universe->id)->count(),
                'economy_speed' => $universe->economy_speed,
                'fleet_speed' => $universe->fleet_speed,
            ]);
        }, 3);

        return redirect()->route('admin.universes')->with('success', ($data['status'] ?? 'active') === 'active' ? 'Univers créé et ouvert.' : 'Univers créé et fermé.');
    }

    /**
     * Opens a closed universe so new players can join it; existing players and worlds remain unchanged.
     */
    public function openUniverse(Request $request, Universe $universe, CelestialNames $celestialNames): RedirectResponse
    {
        DB::transaction(function () use ($request, $universe, $celestialNames): void {
            $universe = Universe::query()->lockForUpdate()->findOrFail($universe->id);
            if ($universe->status !== 'closed') {
                throw ValidationException::withMessages(['universe' => 'Cet univers est déjà ouvert.']);
            }

            $universe->status = 'active';
            $universe->save();
            $celestialNames->preGenerate($universe);
            $this->audit($request, 'universe_opened', null, null, [
                'universe_id' => $universe->id,
                'name' => $universe->name,
                'slug' => $universe->slug,
            ]);
        }, 3);

        return redirect()->route('admin.universes')->with('success', 'Univers ouvert.');
    }

    /**
     * Adds a bounded amount of a catalog element to an eligible player's planet or empire state.
     *
     * The transaction locks the target and planet, rejects conflicting queues/requirements and field or missile
     * capacity overflow, then writes the adjustment and audit record together. Buildings and solar satellites
     * settle economy first so the resulting stock/field state is current.
     */
    public function storeElement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'planet_id' => ['required', 'integer', 'min:1'],
            'category' => ['required', 'string', 'in:buildings,research,ships,defences,officers'],
            'key' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'integer', 'between:1,100000'],
        ]);
        $definitions = $this->elementDefinitions();
        $definition = $definitions[$data['category']][$data['key']] ?? null;
        if ($definition === null) {
            throw ValidationException::withMessages(['key' => 'Cet élément est inconnu.']);
        }

        DB::transaction(function () use ($request, $data, $definition): void {
            $target = User::query()->lockForUpdate()->findOrFail($data['player_id']);
            $planet = Planet::query()->whereKey($data['planet_id'])
                ->whereIn('user_id', $this->profileIds($target))
                ->lockForUpdate()->firstOrFail();
            $this->ensureEligibleTarget($request, $target, (int) $planet->universe_id);
            $empire = User::query()->lockForUpdate()->findOrFail($planet->user_id);
            $amount = (int) $data['amount'];
            $category = $data['category'];
            $column = $definition['column'];
            $owner = in_array($category, ['research', 'officers'], true) ? $empire : $planet;

            if ($category === 'buildings') {
                if ($planet->buildingQueue()->exists()) {
                    throw ValidationException::withMessages(['key' => 'La file de construction doit être vide.']);
                }
                $planet = $this->economy->materialize($planet);
                $owner = $planet;
                $maximum = $this->economy->maximumBuildingLevel($data['key']);
            } elseif ($category === 'research') {
                if ($empire->researchQueues()->exists()) {
                    throw ValidationException::withMessages(['key' => 'Une recherche est déjà en cours.']);
                }
                $maximum = 30;
            } elseif ($category === 'officers') {
                if (DB::table('planet_unit_queues')->whereIn('planet_id', $empire->planets()->select('id'))
                    ->where('unit_type', 'officers')->where('unit_code', $definition['code'])->exists()) {
                    throw ValidationException::withMessages(['key' => 'Cet officier est déjà en cours de recrutement.']);
                }
                $maximum = $definition['max'];
            } else {
                $queued = DB::table('planet_unit_queues')->where('unit_code', $definition['code'])
                    ->where('unit_type', $category);
                if (! empty($definition['uniqueEmpire'])) {
                    $queued->whereIn('planet_id', $empire->planets()->select('id'));
                    if ($empire->planets()->where($column, '>', 0)->exists() || $empire->fleets()->exists()) {
                        throw ValidationException::withMessages(['key' => 'Cette unité unique ne peut pas être ajoutée tant qu’elle existe ou qu’une flotte est présente.']);
                    }
                } else {
                    $queued->where('planet_id', $planet->id);
                }
                if ($queued->exists()) {
                    throw ValidationException::withMessages(['key' => 'Cet élément est déjà dans une file de production.']);
                }
                $unitCatalog = $this->production->catalog($planet, $empire, $category)['units'];
                $entry = collect($unitCatalog)->firstWhere('code', $definition['code']);
                if (! $entry || ! $entry['requirementsMet']) {
                    throw ValidationException::withMessages(['key' => 'Les prérequis de cette unité ne sont pas remplis.']);
                }
                if ($category === 'defences' && in_array($definition['code'], [502, 503], true)) {
                    $usedCapacity = (int) $planet->unit_502 + 2 * (int) $planet->unit_503;
                    $pendingMissiles = DB::table('planet_unit_queues')
                        ->where('planet_id', $planet->id)->where('unit_type', 'defences')
                        ->whereIn('unit_code', [502, 503])->get(['unit_code', 'quantity', 'quantity_completed']);
                    foreach ($pendingMissiles as $pending) {
                        $usedCapacity += ((int) $pending->quantity - (int) $pending->quantity_completed)
                            * ((int) $pending->unit_code === 503 ? 2 : 1);
                    }
                    $requiredCapacity = $amount * ($definition['code'] === 503 ? 2 : 1);
                    if ($usedCapacity + $requiredCapacity > 10 * $this->production->missileSiloLevel($planet)) {
                        throw ValidationException::withMessages(['amount' => 'La capacité du silo de missiles serait dépassée.']);
                    }
                }
                $maximum = ! empty($definition['unique']) ? 1 : 1_000_000_000;
            }

            if ($column === 'unit_212') {
                $planet = $this->economy->materialize($planet);
                $owner = $planet;
            }

            $before = (int) $owner->{$column};
            if ($amount > $maximum - $before) {
                throw ValidationException::withMessages(['amount' => 'La limite de cet élément serait dépassée.']);
            }
            if ($category === 'buildings') {
                $newFields = (int) $planet->fields + ($data['key'] === 'terraformer' ? 5 * $amount : 0);
                $usedFields = collect($this->economy->administrativeBuildings())
                    ->sum(fn ($building) => (int) $planet->{$building['level']});
                if ($newFields > 65535 || $usedFields + $amount > $newFields) {
                    throw ValidationException::withMessages(['amount' => 'La limite de cases de la planète serait dépassée.']);
                }
                $planet->fields = $newFields;
            }
            $owner->{$column} = ($category === 'research' ? $empire->rawResearchLevel($column) : $before) + $amount;
            $owner->save();
            $this->audit($request, 'element_added', $target->id, $planet->id, [
                'category' => $category, 'key' => $data['key'], 'amount' => $amount,
                'before' => $before, 'after' => $before + $amount,
            ]);
        }, 3);

        return redirect()->route('admin.elements', ['player' => $data['player_id'], 'planet' => $data['planet_id']])
            ->with('success', 'Élément ajouté.');
    }

    /**
     * Adds at least one resource to an eligible player's planet without exceeding computed storage capacities.
     *
     * Production is materialized first; the resource change and before/added/after audit details commit together.
     */
    public function storeResources(Request $request, PlanetEconomy $economy): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'planet_id' => ['required', 'integer', 'min:1'],
            'metal' => ['required', 'integer', 'between:0,1000000000'],
            'crystal' => ['required', 'integer', 'between:0,1000000000'],
            'deuterium' => ['required', 'integer', 'between:0,1000000000'],
        ]);
        if ((int) $data['metal'] + (int) $data['crystal'] + (int) $data['deuterium'] === 0) {
            throw ValidationException::withMessages(['metal' => 'Indiquez au moins une ressource à ajouter.']);
        }

        DB::transaction(function () use ($request, $data, $economy): void {
            $target = User::query()->lockForUpdate()->findOrFail($data['player_id']);
            $planet = Planet::query()->whereKey($data['planet_id'])
                ->whereIn('user_id', $this->profileIds($target))
                ->lockForUpdate()->firstOrFail();
            $this->ensureEligibleTarget($request, $target, (int) $planet->universe_id);
            $planet = $economy->materialize($planet);
            $before = $planet->only('metal', 'crystal', 'deuterium');
            $capacities = $economy->storageCapacities($planet);
            foreach (['metal', 'crystal', 'deuterium'] as $resource) {
                if ((int) $data[$resource] > 0 && (int) $planet->{$resource} + (int) $data[$resource] > $capacities[$resource]) {
                    throw ValidationException::withMessages([$resource => 'La capacité de stockage serait dépassée.']);
                }
                $planet->{$resource} += (int) $data[$resource];
            }
            $planet->save();
            $this->audit($request, 'resources_added', $target->id, $planet->id, [
                'before' => $before,
                'added' => array_map('intval', array_intersect_key($data, array_flip(['metal', 'crystal', 'deuterium']))),
                'after' => $planet->only('metal', 'crystal', 'deuterium'),
            ]);
        }, 3);

        return redirect()->route('admin.resources', ['player' => $data['player_id'], 'planet' => $data['planet_id']])
            ->with('success', 'Ressources ajoutées.');
    }

    /**
     * Assigns an admin level from 0 to 3, preserving the founder account and auditing the previous/new level.
     *
     * The target is locked and may not be the actor or a level-four founder.
     */
    public function updateRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'admin_level' => ['required', 'integer', 'between:0,3'],
            'universe_ids' => ['nullable', 'array', 'list'],
            'universe_ids.*' => ['required', 'integer', 'distinct', Rule::exists('universes', 'id')],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($data['player_id']);
            $access = app(AdminAccess::class);
            $account = User::query()->where('commander_id', $target->commander_id)->whereNull('universe_id')->lockForUpdate()->firstOrFail();
            $actorLevel = $access->globalLevel($request->user());
            $previousLevel = $access->globalLevel($account);
            $level = (int) $data['admin_level'];
            $universeIds = $data['universe_ids'] ?? [];

            if ($target->commander_id === $request->user()->commander_id || $previousLevel >= $actorLevel || $level >= $actorLevel) {
                throw ValidationException::withMessages(['player_id' => 'Vous ne pouvez pas modifier ce compte ou lui attribuer ce niveau.']);
            }
            if ($level < 3 && $previousLevel < 3 && $universeIds === []) {
                throw ValidationException::withMessages(['universe_ids' => 'Sélectionnez au moins un univers.']);
            }
            if ($previousLevel >= 3 && $level > 0 && $level < 3) {
                throw ValidationException::withMessages(['admin_level' => 'Retirez d’abord le rôle global.']);
            }

            if ($level === 3 || ($level === 0 && $previousLevel >= 3)) {
                $account->forceFill(['admin_level' => $level])->save();
                $this->audit($request, 'role_changed', $account->id, null, [
                    'commander_id' => $account->commander_id, 'before' => $previousLevel, 'after' => $level,
                ]);
            } else {
                foreach ($universeIds as $universeId) {
                    $staff = DB::table('universe_staff')->where('commander_id', $account->commander_id)->where('universe_id', $universeId);
                    $before = (int) $staff->value('level');
                    if ($level === 0) {
                        $staff->delete();
                    } else {
                        DB::table('universe_staff')->updateOrInsert(
                            ['commander_id' => $account->commander_id, 'universe_id' => $universeId],
                            ['level' => $level, 'updated_at' => now(), 'created_at' => now()],
                        );
                    }
                    $this->audit($request, 'role_changed', $account->id, null, [
                        'commander_id' => $account->commander_id, 'before' => $before, 'after' => $level,
                    ], (int) $universeId);
                }
            }
        }, 3);

        return redirect()->route('admin.roles', ['player' => $data['player_id']])
            ->with('success', 'Niveau administratif mis à jour.');
    }

    /**
     * Suspends a lower-privilege, non-self target for one to 365 days and records the reason in the audit log.
     *
     * Already-active suspensions are rejected; target state and audit event are persisted atomically.
     */
    public function suspend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'days' => ['required', 'integer', 'between:1,365'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($data['player_id']);
            $this->ensureEligibleTarget($request, $target);
            if ($target->isSuspended()) {
                throw ValidationException::withMessages(['player_id' => 'Ce compte est déjà suspendu.']);
            }
            $until = now()->addDays((int) $data['days']);
            User::query()->where('commander_id', $target->commander_id)->lockForUpdate()->update([
                'suspended_until' => $until,
                'suspension_reason' => $data['reason'],
            ]);
            $this->audit($request, 'account_suspended', $target->id, null, [
                'until' => $until->toIso8601String(), 'reason' => $data['reason'],
            ]);
        }, 3);

        return redirect()->route('admin.index', ['player' => $data['player_id']])
            ->with('success', 'Compte suspendu.');
    }

    /**
     * Clears a lower-privilege target's suspension deadline/reason and audits the previous suspension details.
     *
     * The operation is rejected when the target is not suspended and is committed atomically with its audit row.
     */
    public function unsuspend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($data['player_id']);
            $this->ensureEligibleTarget($request, $target);
            if (! $target->suspended_until) {
                throw ValidationException::withMessages(['player_id' => 'Ce compte n’est pas suspendu.']);
            }
            $previous = ['until' => $target->suspended_until->toIso8601String(), 'reason' => $target->suspension_reason];
            User::query()->where('commander_id', $target->commander_id)->lockForUpdate()->update([
                'suspended_until' => null,
                'suspension_reason' => null,
            ]);
            $this->audit($request, 'account_unsuspended', $target->id, null, $previous);
        }, 3);

        return redirect()->route('admin.index', ['player' => $data['player_id']])
            ->with('success', 'Suspension levée.');
    }

    /**
     * Publishes an announcement to a snapshot of all current user ids and records its audit event atomically.
     */
    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $id = DB::table('admin_announcements')->insertGetId([
                'actor_id' => $request->user()->id,
                'body' => $data['body'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('admin_announcement_recipients')->insertUsing(
                ['announcement_id', 'user_id'],
                DB::table('users')->selectRaw('? as announcement_id, id', [$id]),
            );
            $this->audit($request, 'announcement_created', null, null, [
                'announcement_id' => $id,
                'body' => $data['body'],
            ]);
        }, 3);

        return redirect()->route('admin.index')->with('success', 'Annonce publiée.');
    }

    /**
     * Marks an existing announcement as revoked once, preserving its record and recipient history.
     *
     * The announcement row is locked; missing ids return 404 and repeated revocation is rejected. The revocation
     * timestamp and audit event commit together.
     */
    public function revokeAnnouncement(Request $request, int $announcement): RedirectResponse
    {
        DB::transaction(function () use ($request, $announcement): void {
            $message = DB::table('admin_announcements')->where('id', $announcement)->lockForUpdate()->first();
            abort_if(! $message, 404);
            if ($message->revoked_at !== null) {
                throw ValidationException::withMessages(['announcement' => 'Cette annonce a déjà été retirée.']);
            }
            DB::table('admin_announcements')->where('id', $announcement)
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
            $this->audit($request, 'announcement_revoked', null, null, ['announcement_id' => $announcement]);
        }, 3);

        return redirect()->route('admin.index')->with('success', 'Annonce retirée.');
    }

    /**
     * Builds shared administration page props, limiting overview/audit/catalog queries to the active mode.
     *
     * A selected planet id is retained only when it belongs to the selected player; player results preserve
     * validated search and pagination query parameters.
     *
     * @param  Request  $request  Validated selection/search query context.
     * @param  'overview'|'elements'|'resources'|'roles'|'universes'  $mode  Page data mode.
     */
    private function page(Request $request, string $mode): Response
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'player' => ['nullable', 'integer', 'min:1'],
            'planet' => ['nullable', 'integer', 'min:1'],
        ]);

        $allowedUniverses = app(AdminAccess::class)->manageableUniverseIds($request->user(), $mode === 'resources' ? 2 : 1);
        $playerProps = $this->playerSelectionProps($data, $allowedUniverses);

        return inertia('Admin/Index', array_merge(
            ['mode' => $mode, 'roleUniverses' => $mode === 'roles' ? Universe::query()->orderBy('name')->get(['id', 'name']) : []],
            $playerProps,
            $this->modeSpecificProps($mode, $allowedUniverses),
        ));
    }

    /**
     * Builds the player, selected-player, and selected-planet props shared by administration pages.
     *
     * @param  array<string, mixed>  $data
     * @param  Collection<int, int>|null  $allowedUniverses
     * @return array{players: LengthAwarePaginator, selectedPlayer: ?User, selectedPlanetId: ?int}
     */
    private function playerSelectionProps(array $data, ?Collection $allowedUniverses): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $accounts */
        $accounts = User::query()->whereNull('universe_id')
            ->when($allowedUniverses !== null, fn ($query) => $query->whereIn('commander_id', DB::table('commander_profiles')->whereIn('universe_id', $allowedUniverses)->select('commander_id')))
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')->get(['id', 'commander_id', 'name', 'admin_level']);
        $profilesByAccount = DB::table('commander_profiles')->whereIn('commander_id', $accounts->pluck('commander_id'))
            ->get()->groupBy('commander_id');
        $legacyProfiles = User::query()->whereIn('commander_id', $accounts->pluck('commander_id'))
            ->whereNotNull('universe_id')->whereNotIn('id', $profilesByAccount->flatten()->pluck('profile_user_id'))
            ->get()->groupBy('commander_id');
        $profileIds = $profilesByAccount->flatten()->pluck('profile_user_id')->merge($legacyProfiles->flatten()->pluck('id'));
        if ($allowedUniverses !== null) {
            $profileIds = User::query()->whereIn('id', $profileIds)->whereIn('universe_id', $allowedUniverses)->pluck('id');
        }
        $profiles = User::query()->whereIn('id', $profileIds)
            ->with(['universe:id,name', 'planets' => fn ($query) => $query->select(['id', 'user_id', 'universe_id', 'name', 'galaxy', 'system', 'position'])])
            ->get()->keyBy('id');
        $players = $accounts->map(fn (User $account): User => $this->attachPlayerProfiles(
            $account, $profiles, $profilesByAccount, $legacyProfiles, $allowedUniverses,
        ));
        $players = new LengthAwarePaginator(
            $players->forPage((int) request()->query('page', 1), 20)->values(),
            $players->count(), 20, (int) request()->query('page', 1),
            ['path' => request()->url(), 'query' => request()->query()],
        );
        $players->withQueryString();

        $selectedPlayer = $this->selectedPlayer($data, $allowedUniverses, $profiles, $profilesByAccount, $legacyProfiles);
        $selectedPlanetId = isset($data['planet']) && $selectedPlayer?->planets->contains('id', (int) $data['planet'])
            ? (int) $data['planet']
            : null;

        return [
            'players' => $players,
            'selectedPlayer' => $selectedPlayer,
            'selectedPlanetId' => $selectedPlanetId,
        ];
    }

    private function selectedPlayer(array $data, ?Collection $allowedUniverses, Collection $profiles, Collection $profilesByAccount, Collection $legacyProfiles): ?User
    {
        $selectedPlayer = isset($data['player'])
            ? User::query()->whereNull('universe_id')
                ->when($allowedUniverses !== null, fn ($query) => $query->whereIn('commander_id', DB::table('commander_profiles')->whereIn('universe_id', $allowedUniverses)->select('commander_id')))
                ->whereKey((int) $data['player'])
                ->firstOrFail([
                    'id', 'commander_id', 'name', 'email', 'admin_level', 'suspended_until', 'suspension_reason',
                    'registered_country',
                ])
            : null;
        if ($selectedPlayer && $allowedUniverses === null) {
            $selectedPlayer->setAttribute('staff_roles', DB::table('universe_staff')
                ->join('universes', 'universes.id', '=', 'universe_staff.universe_id')
                ->where('commander_id', $selectedPlayer->commander_id)
                ->orderBy('universes.name')->get(['universes.id', 'universes.name', 'universe_staff.level']));
        }
        if ($selectedPlayer && ! $selectedPlayer->hasAttribute('planets')) {
            $this->attachPlayerProfiles($selectedPlayer, $profiles, $profilesByAccount, $legacyProfiles, $allowedUniverses);
        }

        if ($selectedPlayer) {
            $this->attachPlayerSessionMetadata($selectedPlayer);
        }

        return $selectedPlayer;
    }

    /**
     * @param  Collection<int, User>  $profiles
     * @param  Collection<string, Collection<int, \stdClass>>  $profilesByAccount
     * @param  Collection<string, Collection<int, User>>  $legacyProfiles
     * @param  Collection<int, int>|null  $allowedUniverses
     */
    private function attachPlayerProfiles(User $account, Collection $profiles, Collection $profilesByAccount, Collection $legacyProfiles, ?Collection $allowedUniverses): User
    {
        $ownedProfiles = $profilesByAccount->get($account->commander_id, collect())
            ->map(fn ($mapping) => $profiles->get($mapping->profile_user_id));
        $ownedProfiles = $ownedProfiles->merge($legacyProfiles->get($account->commander_id, collect())
            ->map(fn (User $profile) => $profiles->get($profile->id)))->filter();

        $factionLookup = [];
        $universeIds = $ownedProfiles->pluck('universe_id')->filter()->unique()->values();
        if ($universeIds->isNotEmpty()) {
            foreach (Faction::query()->whereIn('universe_id', $universeIds)->get(['universe_id', 'key', 'name']) as $faction) {
                $factionLookup[(int) $faction->universe_id][(string) $faction->key] = (string) $faction->name;
            }
        }
        $account->setAttribute('planets', $ownedProfiles->flatMap->planets
            ->filter(fn (Planet $planet) => $allowedUniverses === null || $allowedUniverses->contains((int) $planet->universe_id))->values());
        $account->setAttribute('profiles', $ownedProfiles->map(fn (User $profile) => [
            'id' => $profile->id, 'universe_id' => $profile->universe_id,
            'universe_name' => $profile->universe?->name, 'name' => $profile->name,
            'faction_key' => $profile->faction_key,
            'faction_name' => $factionLookup[(int) $profile->universe_id][(string) $profile->faction_key] ?? null,
        ])->values());

        return $account;
    }

    private function attachPlayerSessionMetadata(User $account): void
    {
        if (config('session.driver') !== 'database') {
            $account->setAttribute('session', null);

            return;
        }

        $profileIds = DB::table('commander_profiles')
            ->where('commander_id', $account->commander_id)->select('profile_user_id');
        $userIds = User::query()->where('commander_id', $account->commander_id)
            ->orWhereIn('id', $profileIds)->pluck('id');
        $record = DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->whereIn('user_id', $userIds)
            ->orderByDesc('last_activity')
            ->first(['ip_address', 'user_agent', 'payload', 'last_activity']);

        if (! $record) {
            $account->setAttribute('session', null);

            return;
        }

        $sessionData = [];
        $decoded = base64_decode((string) $record->payload, true);
        if ($decoded !== false) {
            if (config('session.encrypt')) {
                try {
                    $decoded = Crypt::decrypt($decoded);
                } catch (DecryptException) {
                    $decoded = false;
                }
            }

            if (is_string($decoded)) {
                $data = config('session.serialization', 'php') === 'json'
                    ? json_decode($decoded, true)
                    : @unserialize($decoded, ['allowed_classes' => false]);
                if (is_array($data)) {
                    $sessionData = $data;
                }
            }
        }

        $tracking = is_array($sessionData['tracking'] ?? null) ? $sessionData['tracking'] : [];
        $auth = is_array($sessionData['auth'] ?? null) ? $sessionData['auth'] : [];
        $loggedInAt = isset($auth['logged_in_at']) ? (int) $auth['logged_in_at'] : null;

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        $lastActivity = (int) $record->last_activity;
        $isOnline = $lastActivity >= now()->subSeconds($lifetimeSeconds)->timestamp;

        $durationSeconds = null;
        if ($loggedInAt) {
            $durationSeconds = max(0, ($isOnline ? now()->timestamp : $lastActivity) - $loggedInAt);
        }

        $account->setAttribute('session', [
            'ip_address' => $record->ip_address,
            'user_agent' => $record->user_agent,
            'last_page' => $tracking['last_url'] ?? null,
            'is_online' => $isOnline,
            'duration_seconds' => $durationSeconds,
            'last_activity' => $lastActivity,
            'country' => app(IpCountryLookup::class)->countryFor($record->ip_address),
            'vpn' => null,
        ]);
    }

    /**
     * Builds the props specific to the requested administration page mode.
     *
     * @param  Collection<int, int>|null  $allowedUniverses
     * @return array<string, mixed>
     */
    private function modeSpecificProps(string $mode, ?Collection $allowedUniverses): array
    {
        return [
            'overview' => $mode === 'overview' ? [
                'players' => User::query()->whereNull('universe_id')->count(),
                'planets' => Planet::query()->when($allowedUniverses !== null, fn ($query) => $query->whereIn('universe_id', $allowedUniverses))->count(),
                'universes' => Universe::query()->when($allowedUniverses !== null, fn ($query) => $query->whereIn('id', $allowedUniverses))->count(),
                'fleets' => Fleet::query()->where('status', 'outbound')->when($allowedUniverses !== null, fn ($query) => $query->whereIn('universe_id', $allowedUniverses))->count(),
            ] : null,
            'activeFleets' => $mode === 'overview' ? DB::table('fleets')
                ->join('users', 'users.id', '=', 'fleets.user_id')
                ->where('fleets.status', 'outbound')
                ->when($allowedUniverses !== null, fn ($query) => $query->whereIn('fleets.universe_id', $allowedUniverses))
                ->orderBy('fleets.arrives_at')->orderBy('fleets.id')
                ->limit(25)->get(['fleets.id', 'fleets.mission', 'fleets.arrives_at', 'users.name as player']) : [],
            'adminAnnouncements' => $mode === 'overview' ? DB::table('admin_announcements')
                ->orderByDesc('id')->paginate(10, ['id', 'body', 'created_at', 'revoked_at'], 'announcements_page')
                ->withQueryString() : null,
            'auditLogs' => $mode === 'roles' ? DB::table('admin_audit_logs')->orderByDesc('id')->limit(50)
                ->get(['id', 'actor_id', 'actor_level', 'target_user_id', 'planet_id', 'action', 'details', 'created_at']) : [],
            'universes' => $mode === 'universes' ? $this->universeProps() : [],
            'catalog' => $mode === 'elements' ? collect($this->elementDefinitions())
                ->flatMap(fn ($items, $category) => collect($items)->map(fn ($item, $key) => [
                    'category' => $category, 'key' => (string) $key, 'label' => $item['label'],
                ])->values())->values() : [],
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function universeProps(): Collection
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Universe> $universes */
        $universes = Universe::query()->orderBy('id')->get([
            'id', 'name', 'slug', 'status', 'galaxies', 'systems_per_galaxy', 'economy_speed', 'fleet_speed',
        ]);

        return $universes->map(fn (Universe $universe): array => [
            ...$universe->toArray(),
            'named_systems' => min(
                (int) $universe->galaxies * (int) $universe->systems_per_galaxy,
                DB::table('universe_system_names')->where('universe_id', $universe->id)->count(),
            ),
        ])->values();
    }

    /**
     * Combines canonical economy, research, unit, and officer metadata into the admin adjustment lookup.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function elementDefinitions(): array
    {
        $buildings = [];
        foreach ($this->economy->administrativeBuildings() as $key => $building) {
            $buildings[$key] = ['column' => $building['level'], 'label' => (isset($building['extension']) ? 'extensionCatalog.items.' : 'buildingCatalog.').$key.'.name'];
        }
        $research = [];
        foreach ($this->research->administrativeTechnologies() as $key => $technology) {
            $research[$key] = ['column' => $technology['column'], 'label' => 'research.'.$key];
        }
        $units = [];
        $columns = $this->production->administrativeUnitColumns();
        foreach ($this->production->administrativeUnits() as $category => $definitions) {
            foreach ($definitions as $code => $unit) {
                $units[$category][(string) $code] = [
                    ...$unit, 'code' => $code, 'column' => $columns[$code], 'label' => $unit['name'],
                ];
            }
        }
        $officers = [];
        $columns = $this->production->administrativeOfficerColumns();
        foreach ($this->production->administrativeOfficers() as $code => $officer) {
            $officers[(string) $code] = [
                ...$officer, 'code' => $code, 'column' => $columns[$code], 'label' => $officer['name'],
            ];
        }

        return ['buildings' => $buildings, 'research' => $research, ...$units, 'officers' => $officers];
    }

    /**
     * Writes an immutable audit snapshot of the actor, action, target context, and action-specific details.
     *
     * @param  array<string, mixed>  $details
     */
    private function audit(Request $request, string $action, ?int $targetUserId, ?int $planetId, array $details, ?int $universeId = null): void
    {
        $universeId ??= $planetId ? Planet::query()->whereKey($planetId)->value('universe_id') : null;
        DB::table('admin_audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'actor_level' => $universeId !== null ? app(AdminAccess::class)->levelFor($request->user(), $universeId) : app(AdminAccess::class)->highestLevel($request->user()),
            'target_user_id' => $targetUserId,
            'planet_id' => $planetId,
            'universe_id' => $universeId,
            'action' => $action,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Returns the game-profile ids linked to an account, including its legacy direct profile during migration rollout.
     *
     * @return array<int>
     */
    private function profileIds(User $account): array
    {
        $ids = DB::table('commander_profiles')->where('commander_id', $account->commander_id)->pluck('profile_user_id')->all();
        $ids = array_merge($ids, User::query()->where('commander_id', $account->commander_id)
            ->whereNotNull('universe_id')->pluck('id')->all());

        if ($account->universe_id !== null) {
            $ids[] = $account->id;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function ensureEligibleTarget(Request $request, User $target, ?int $universeId = null): void
    {
        $access = app(AdminAccess::class);
        $actorLevel = $universeId === null ? $access->globalLevel($request->user()) : $access->levelFor($request->user(), $universeId);
        $targetLevel = $universeId === null ? $access->highestLevel($target) : $access->levelFor($target, $universeId);
        abort_if($actorLevel < ($universeId === null ? 3 : 2), 403);
        if ($universeId !== null && $actorLevel === 4 && $target->commander_id === $request->user()->commander_id) {
            return;
        }
        if ($target->id === $request->user()->id || $target->commander_id === $request->user()->commander_id
            || $targetLevel >= $actorLevel) {
            throw ValidationException::withMessages(['player_id' => 'Vous ne pouvez pas modifier votre propre compte ou un compte de niveau égal ou supérieur.']);
        }
    }
}
