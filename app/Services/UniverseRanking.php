<?php

namespace App\Services;

use App\Models\Fleet;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UniverseRanking
{
    public function __construct(
        private PlanetEconomy $economy,
        private ResearchService $research,
        private UnitProductionService $production,
    ) {}

    /**
     * Rank all profiles in the universe by their average across five categories.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function standings(int $universeId): Collection
    {
        $entries = collect();
        $buildings = array_column($this->economy->administrativeBuildings(), 'level');
        $technologies = array_column($this->research->administrativeTechnologies(), 'column');
        $officers = $this->production->administrativeOfficerColumns();
        $units = $this->production->administrativeUnitColumns();
        $shipCodes = array_keys($this->production->administrativeUnits()['ships']);
        $defenceCodes = array_keys($this->production->administrativeUnits()['defences']);

        User::query()->where('universe_id', $universeId)
            ->with(['planets' => fn ($query) => $query->where('universe_id', $universeId)->whereNull('destroyed_at')])
            ->chunkById(200, function ($profiles) use ($universeId, $entries, $buildings, $technologies, $officers, $units, $shipCodes, $defenceCodes): void {
                $planetIds = $profiles->flatMap(fn (User $profile) => $profile->planets->pluck('id'));
                $moons = DB::table('moon_stocks')->whereIn('planet_id', $planetIds)->get()->groupBy('planet_id');
                $fleets = Fleet::query()->where('universe_id', $universeId)->whereIn('user_id', $profiles->pluck('id'))
                    ->whereIn('status', ['outbound', 'returning', 'stationed'])->get(['user_id', 'ships'])->groupBy('user_id');

                foreach ($profiles as $profile) {
                    $points = ['buildings' => 0, 'research' => 0, 'fleet' => 0, 'defences' => 0, 'officers' => 0];
                    foreach ($buildings as $column) {
                        foreach ($profile->planets as $planet) {
                            $points['buildings'] += (int) $planet->{$column};
                        }
                    }
                    foreach ($technologies as $column) {
                        $points['research'] += $profile->rawResearchLevel($column);
                    }
                    foreach ($officers as $column) {
                        $points['officers'] += (int) $profile->{$column};
                    }
                    foreach ($profile->planets as $planet) {
                        foreach ($shipCodes as $code) {
                            $points['fleet'] += (int) $planet->{$units[$code]};
                        }
                        foreach ($defenceCodes as $code) {
                            $points['defences'] += (int) $planet->{$units[$code]};
                        }
                        foreach ($moons->get($planet->id, []) as $moon) {
                            $points['buildings'] += (int) $moon->moon_base_level + (int) $moon->phalanx_level
                                + (int) $moon->jump_gate_level + (int) $moon->missile_silo_level;
                            $stock = json_decode($moon->unit_stock ?? '[]', true, 512, JSON_THROW_ON_ERROR);
                            $this->addUnits($points, $stock ?? [], $shipCodes, $defenceCodes);
                        }
                    }
                    foreach ($fleets->get($profile->id, []) as $fleet) {
                        $this->addUnits($points, $fleet->ships ?? [], $shipCodes, $defenceCodes);
                    }
                    $entries->push([
                        'id' => $profile->id, 'name' => $profile->name, 'points' => $points,
                        'total' => array_sum($points), 'average' => array_sum($points) / count($points),
                        'profile' => $points['fleet'] <=> ($points['buildings'] + $points['defences']),
                    ]);
                }
            });

        $sorted = $entries->sort(fn (array $first, array $second): int => ($second['total'] <=> $first['total']) ?: ($first['id'] <=> $second['id']))->values();
        $previousTotal = null;
        $rank = 0;

        return $sorted->map(function (array $entry, int $index) use (&$previousTotal, &$rank): array {
            if ($entry['total'] !== $previousTotal) {
                $rank = $index + 1;
                $previousTotal = $entry['total'];
            }

            return [...$entry, 'rank' => $rank, 'profile' => match ($entry['profile']) {
                1 => 'aggressive', -1 => 'defensive', default => 'balanced',
            }];
        });
    }

    /** Add ships and defences from a fleet or lunar inventory. */
    private function addUnits(array &$points, array $stock, array $shipCodes, array $defenceCodes): void
    {
        foreach ($shipCodes as $code) {
            $points['fleet'] += max(0, (int) ($stock[$code] ?? 0));
        }
        foreach ($defenceCodes as $code) {
            $points['defences'] += max(0, (int) ($stock[$code] ?? 0));
        }
    }
}
