<?php

namespace App\Services;

use App\Models\Fleet;
use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArtifactExcavation
{
    public const ARTIFACTS = ['synchronous_metaflux', 'crystallium_9', 'pyroplasma_nova'];

    public function draw(User $user): ?string
    {
        if ($user->universe_id === null || ! app(GameModules::class)->extensionEnabled('world_of_wonders', $user->universe_id)) {
            throw ValidationException::withMessages(['draw' => 'Cette extension est désactivée.']);
        }

        return DB::transaction(function () use ($user): ?string {
            User::query()->where('commander_id', $user->commander_id)->orderBy('id')->lockForUpdate()->get(['id']);
            Universe::query()->whereKey($user->universe_id)->lockForUpdate()->firstOrFail();
            if (! $this->hasExcavator($user)) {
                throw ValidationException::withMessages(['draw' => 'Construisez d’abord une excavatrice sur une de vos planètes.']);
            }
            if (DB::table('artifact_holdings')->where('commander_id', $user->commander_id)->exists()) {
                throw ValidationException::withMessages(['draw' => 'Utilisez votre artéfact avant de lancer une nouvelle recherche.']);
            }
            $today = now('UTC')->toDateString();
            $lastDraw = DB::table('artifact_draws')->where('commander_id', $user->commander_id)->first();

            if ($lastDraw && $lastDraw->drawn_on === $today) {
                throw ValidationException::withMessages(['draw' => 'Vous avez déjà effectué votre recherche aujourd’hui.']);
            }

            DB::table('artifact_draws')->updateOrInsert(['commander_id' => $user->commander_id], [
                'drawn_on' => $today, 'updated_at' => now(), 'created_at' => $lastDraw->created_at ?? now(),
            ]);

            if ($this->random(1, 1000) !== 1) {
                return null;
            }

            $heldKeys = DB::table('artifact_holdings')->where('universe_id', $user->universe_id)->pluck('artifact_key')->all();
            $available = array_values(array_diff(self::ARTIFACTS, $heldKeys));
            if ((bool) User::query()->whereKey($user->id)->value('crystallium_bonus')) {
                $available = array_values(array_diff($available, ['crystallium_9']));
            }
            $schematics = DB::table('artifact_effects')->where('user_id', $user->id)->where('artifact_key', 'pyroplasma_nova')->pluck('target')->all();
            $eligibleShipKeys = collect(app(UnitProductionService::class)->administrativeUnits()['ships'])
                ->filter(fn (array $ship, int $code): bool => in_array($ship['rarity'], ['legendary', 'mythic', 'signature'], true)
                    && app(GameModules::class)->elementEnabled($code, $user->universe_id))
                ->pluck('key')->all();
            if (array_diff($eligibleShipKeys, $schematics) === []) {
                $available = array_values(array_diff($available, ['pyroplasma_nova']));
            }
            if ($available === []) {
                return null;
            }

            $key = $available[$this->random(0, count($available) - 1)];
            DB::table('artifact_holdings')->insert([
                'commander_id' => $user->commander_id, 'user_id' => $user->id,
                'universe_id' => $user->universe_id, 'artifact_key' => $key,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $key;
        }, 3);
    }

    public function hasExcavator(User $user): bool
    {
        $planets = $user->planets()->where('universe_id', $user->universe_id)->whereNull('destroyed_at')
            ->whereHas('buildingQueue', fn ($query) => $query->where('building_key', 'excavator')->where('completes_at', '<=', now()))
            ->orderBy('id')->get();
        foreach ($planets as $planet) {
            app(PlanetEconomy::class)->materialize($planet);
        }

        return $user->planets()->where('universe_id', $user->universe_id)->whereNull('destroyed_at')->where('excavator_level', '>', 0)->exists();
    }

    public function useArtifact(User $user, ?int $fleetId, ?string $shipKey, PlanetEconomy $economy, ExplorationMissions $missions, UnitProductionService $production): void
    {
        if ($user->universe_id === null || ! app(GameModules::class)->extensionEnabled('world_of_wonders', $user->universe_id)) {
            throw ValidationException::withMessages(['artifact' => 'Cette extension est désactivée.']);
        }

        DB::transaction(function () use ($user, $fleetId, $shipKey, $economy, $missions, $production): void {
            User::query()->where('commander_id', $user->commander_id)->orderBy('id')->lockForUpdate()->get(['id']);
            $holding = DB::table('artifact_holdings')->where('commander_id', $user->commander_id)
                ->where('user_id', $user->id)->where('universe_id', $user->universe_id)->lockForUpdate()->first();
            if (! $holding) {
                throw ValidationException::withMessages(['artifact' => 'Vous ne possédez aucun artéfact dans cet univers.']);
            }

            if ($holding->artifact_key === 'crystallium_9') {
                $lockedUser = User::query()->whereKey($user->id)->firstOrFail();
                if ($lockedUser->crystallium_bonus) {
                    throw ValidationException::withMessages(['artifact' => 'Ce bonus est déjà actif.']);
                }
                $planets = Planet::query()->where('user_id', $user->id)->where('universe_id', $user->universe_id)->orderBy('id')->lockForUpdate()->get();
                foreach ($planets as $planet) {
                    $economy->materialize($planet);
                }
                $lockedUser->crystallium_bonus = true;
                $lockedUser->save();
                DB::table('artifact_effects')->insert(['user_id' => $user->id, 'universe_id' => $user->universe_id, 'artifact_key' => $holding->artifact_key, 'target' => '', 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($holding->artifact_key === 'synchronous_metaflux') {
                $fleet = Fleet::query()->where('user_id', $user->id)->where('universe_id', $user->universe_id)
                    ->whereKey($fleetId)->lockForUpdate()->first();
                if (! $fleet) {
                    throw ValidationException::withMessages(['fleet' => 'Sélectionnez une flotte en voyage.']);
                }
                $missions->expedite($fleet);
            } elseif ($holding->artifact_key === 'pyroplasma_nova') {
                $ships = $production->administrativeUnits()['ships'];
                $eligible = collect($ships)->filter(fn ($ship): bool => in_array($ship['rarity'], ['legendary', 'mythic', 'signature'], true));
                $code = $eligible->search(fn ($ship): bool => $ship['key'] === $shipKey);
                if ($code === false || ! app(GameModules::class)->elementEnabled((int) $code, $user->universe_id) || ! $this->ownsShip($user, (int) $code)) {
                    throw ValidationException::withMessages(['ship' => 'Sélectionnez un vaisseau légendaire ou supérieur que vous possédez.']);
                }
                if (DB::table('artifact_effects')->where('user_id', $user->id)->where('artifact_key', $holding->artifact_key)->where('target', $shipKey)->exists()) {
                    throw ValidationException::withMessages(['ship' => 'Cette schématique est déjà installée sur ce type de vaisseau.']);
                }
                DB::table('artifact_effects')->insert(['user_id' => $user->id, 'universe_id' => $user->universe_id, 'artifact_key' => $holding->artifact_key, 'target' => $shipKey, 'created_at' => now(), 'updated_at' => now()]);
            } else {
                throw ValidationException::withMessages(['artifact' => 'Artéfact inconnu.']);
            }

            DB::table('artifact_holdings')->where('id', $holding->id)->delete();
        }, 3);
    }

    private function ownsShip(User $user, int $code): bool
    {
        if ($user->planets()->where('universe_id', $user->universe_id)->where('unit_'.$code, '>', 0)->exists()) {
            return true;
        }
        if ($user->fleets()->where('universe_id', $user->universe_id)->whereIn('status', ['outbound', 'returning', 'stationed'])->get(['ships'])->contains(fn (Fleet $fleet): bool => (int) ($fleet->ships[$code] ?? 0) > 0)) {
            return true;
        }

        return DB::table('moon_stocks')->join('planets', 'planets.id', '=', 'moon_stocks.planet_id')
            ->where('planets.user_id', $user->id)->where('planets.universe_id', $user->universe_id)
            ->pluck('moon_stocks.unit_stock')->contains(function ($stock) use ($code): bool {
                $ships = json_decode($stock ?? '{}', true);

                return (int) ($ships[$code] ?? 0) > 0;
            });
    }

    public function eligibleShips(User $user, UnitProductionService $production): array
    {
        return collect($production->administrativeUnits()['ships'])
            ->filter(fn (array $ship, int $code): bool => in_array($ship['rarity'], ['legendary', 'mythic', 'signature'], true)
                && app(GameModules::class)->elementEnabled($code, $user->universe_id) && $this->ownsShip($user, $code))
            ->map(fn (array $ship, int $code): array => ['key' => $ship['key'], 'code' => $code])
            ->values()->all();
    }

    protected function random(int $minimum, int $maximum): int
    {
        return random_int($minimum, $maximum);
    }
}
