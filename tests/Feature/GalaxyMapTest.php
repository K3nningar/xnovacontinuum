<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Tests the application's GalaxyMapTest behavior.
 */

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Planet;
use App\Models\ResearchQueue;
use App\Models\Universe;
use App\Models\User;
use App\Services\CelestialNames;
use App\Services\GalaxyMap;
use App\Services\PlanetEconomy;
use App\Services\StellarEnvironment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GalaxyMapTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_map_exposes_stellar_temperature_and_satellite_yield_for_planet_positions(): void
    {
        $universe = Universe::create(['name' => 'Climate', 'slug' => 'climate']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 13]);
        $map = app(GalaxyMap::class);
        $environment = app(StellarEnvironment::class);
        $this->assertSame(8.0, $environment->satelliteMultiplier(2, 'blue_giant'));
        $this->assertSame(0.12, $environment->satelliteMultiplier(8, 'red_dwarf'));
        $this->assertSame(40, $environment->temperatureForMultiplier(1.0));
        $system = $map->system($universe, $user, 1, 1, 8);

        foreach ($system['slots'] as $slot) {
            if ($slot['kind'] !== 'planet') {
                continue;
            }

            $this->assertSame($environment->maximumTemperature((int) $universe->id, 1, 1, $slot['position']), $slot['maxTemperature']);
            $this->assertSame((float) config("stellar-energy.multipliers.{$slot['position']}.{$system['star']}"), $slot['satelliteMultiplier']);
        }
    }

    public function test_map_hides_distant_players_on_the_server_but_shows_own_planets(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $enemy = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Secret commander']);
        $own = $this->planet($user, 8, 'Home');
        $this->planet($enemy, 15, 'Secret planet');

        $response = $this->actingAs($user)->get(route('galaxy.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Galaxy/Index')
            ->where('galaxy', 1)->where('system', 1)->where('spyLevel', 0)
            ->where('missionConfig.missions', ['transport', 'attack', 'station', 'spy', 'colonize', 'recycle', 'destroy_moon', 'destroy_planet', 'expedition'])
            ->where('missionConfig.planetaryDestroyerAvailable', false)
            ->where('planets.0.coordinates', '1:1:8')
            ->has('slots', 14)
            ->where('slots.0.visible', false)
            ->where('slots.0.requiredSpyLevel', 6)
            ->where('slots.6.planet.name', 'Home')
            ->where('slots.6.planet.owned', true)
            ->where('slots.13.visible', false)
            ->where('slots.13.requiredSpyLevel', 7)
            ->missing('slots.13.planet')
            ->missing('slots.13.kind'));
        $this->assertStringNotContainsString('Secret commander', json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('Secret planet', json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR));

        $user->forceFill(['spy_technology_level' => 7])->save();
        $this->get(route('galaxy.index', ['planet' => $own->id]))->assertInertia(fn (Assert $page) => $page
            ->where('slots.13.planet.name', 'Secret planet')
            ->where('slots.13.planet.owner', 'Secret commander')
            ->where('slots.13.planet.owned', false));
    }

    #[TestWith([8, 0, [8]])]
    #[TestWith([8, 1, [7, 8, 9]])]
    #[TestWith([8, 2, [6, 7, 8, 9, 10]])]
    #[TestWith([2, 2, [2, 3, 4]])]
    #[TestWith([15, 2, [13, 14, 15]])]
    public function test_spy_range_is_centered_on_an_owned_planet_in_the_viewed_system(int $origin, int $level, array $visiblePositions): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => $level]);
        $planet = $this->planet($user, $origin, 'Home');

        $response = $this->actingAs($user)->get(route('galaxy.index', ['planet' => $planet->id, 'system' => 1]));

        $response->assertOk();
        $slots = $response->inertiaProps('slots');
        $this->assertSame($visiblePositions, array_column(array_filter($slots, fn (array $slot): bool => $slot['visible']), 'position'));
        foreach (array_filter($slots, fn (array $slot): bool => ! $slot['visible']) as $slot) {
            $this->assertSame(['position', 'visible', 'requiredSpyLevel'], array_keys($slot));
        }
    }

    public function test_other_owned_planets_remain_visible_outside_selected_planet_spy_range(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $origin = $this->planet($user, 8, 'Home');
        $colony = $this->planet($user, 14, 'Colony');

        $this->actingAs($user)->get(route('galaxy.index', ['planet' => $origin->id]))->assertInertia(fn (Assert $page) => $page
            ->where('slots.12.planet.name', 'Colony')->where('slots.12.planet.owned', true)
            ->where('slots.11.visible', false)->where('slots.11.requiredSpyLevel', 1));
        $this->get(route('galaxy.index', ['planet' => $colony->id]))->assertInertia(fn (Assert $page) => $page
            ->where('slots.6.planet.name', 'Home')->where('slots.11.visible', false)
            ->where('slots.11.requiredSpyLevel', 1));
    }

    public function test_uncolonized_system_hides_its_star_and_planets_even_at_maximum_spy_level(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test', 'galaxies' => 2]);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 100]);
        $enemy = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Hidden commander']);
        $origin = $this->planet($user, 8, 'Home');
        $enemyPlanet = $this->planet($enemy, 9, 'Hidden planet');
        $enemyPlanet->forceFill(['system' => 2])->save();
        $destroyed = $this->planet($user, 10, 'Destroyed colony');
        $destroyed->forceFill(['system' => 2, 'destroyed_at' => now()])->save();

        $response = $this->actingAs($user)->get(route('galaxy.index', ['planet' => $origin->id, 'galaxy' => 1, 'system' => 2]));
        $response->assertInertia(fn (Assert $page) => $page
            ->where('systemVisible', false)->where('star', null)->where('starName', null)->where('slots', []));
        $serialized = json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Hidden planet', $serialized);
        $this->assertStringNotContainsString('Hidden commander', $serialized);

        $colony = $this->planet($user, 11, 'Colony');
        $colony->forceFill(['system' => 2])->save();
        $this->get(route('galaxy.index', ['planet' => $origin->id, 'system' => 2]))->assertInertia(fn (Assert $page) => $page
            ->where('systemVisible', true)->where('slots.7.planet.name', 'Hidden planet')
            ->where('slots.9.planet.name', 'Colony'));
        $this->get(route('galaxy.index', ['planet' => $origin->id, 'galaxy' => 2, 'system' => 2]))->assertInertia(fn (Assert $page) => $page
            ->where('systemVisible', false)->where('star', null)->where('slots', []));

        $colony->forceFill(['destroyed_at' => now()])->save();
        $this->get(route('galaxy.index', ['planet' => $origin->id, 'system' => 2]))->assertInertia(fn (Assert $page) => $page
            ->where('systemVisible', false)->where('starName', null)->where('slots', []));
    }

    public function test_each_colony_extends_visibility_in_its_own_system(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 1]);
        $origin = $this->planet($user, 8, 'Home');
        $first = $this->planet($user, 3, 'First');
        $first->forceFill(['system' => 2])->save();
        $second = $this->planet($user, 12, 'Second');
        $second->forceFill(['system' => 2])->save();

        $response = $this->actingAs($user)->get(route('galaxy.index', ['planet' => $origin->id, 'system' => 2]));
        $response->assertInertia(fn (Assert $page) => $page
            ->where('systemVisible', true)->where('slots.4.visible', false)->where('slots.4.requiredSpyLevel', 3));
        $slots = $response->inertiaProps('slots');
        $this->assertSame([2, 3, 4, 11, 12, 13], array_column(array_filter($slots, fn (array $slot): bool => $slot['visible']), 'position'));
    }

    public function test_fleet_names_and_reports_do_not_reveal_an_uncolonized_system(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 100]);
        $enemy = User::factory()->create(['universe_id' => $universe->id]);
        $origin = $this->planet($user, 8, 'Home');
        $target = $this->planet($enemy, 9, 'Secret destination');
        $target->forceFill(['system' => 2])->save();
        $data = ['universe_id' => $universe->id, 'user_id' => $user->id, 'origin_planet_id' => $origin->id,
            'target_planet_id' => $target->id, 'target_galaxy' => 1, 'target_system' => 2, 'target_position' => 9,
            'mission' => 'spy', 'ships' => [], 'cargo' => ['metal' => 0, 'crystal' => 0, 'deuterium' => 0],
            'arrives_at' => now()->addHour(), 'returns_at' => now()->addHours(2),
            'mission_report' => ['espionage' => ['intelligence' => ['name' => 'Secret intelligence']]]];
        $active = new Fleet;
        $active->forceFill([...$data, 'status' => 'outbound'])->save();
        $completed = new Fleet;
        $completed->forceFill([...$data, 'status' => 'completed', 'outcome' => 'spy_success',
            'combat_report' => ['secret' => 'Secret combat']])->save();

        $response = $this->actingAs($user)->get(route('fleet.index'));
        $response->assertInertia(fn (Assert $page) => $page
            ->where('fleets.0.targetName', null)->where('fleets.0.report', null)
            ->where('reports.0.reportHidden', true)->where('reports.0.report', null)->where('reports.0.combat', null));
        $serialized = json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Secret destination', $serialized);
        $this->assertStringNotContainsString('Secret intelligence', $serialized);
        $this->assertStringNotContainsString('Secret combat', $serialized);

        $colony = new Planet(['name' => 'Colony']);
        $colony->forceFill(['universe_id' => $universe->id, 'user_id' => $user->id, 'galaxy' => 1, 'system' => 2,
            'position' => 8, 'resources_updated_at' => now()])->save();
        $this->get(route('fleet.index'))->assertInertia(fn (Assert $page) => $page
            ->where('fleets.0.targetName', 'Secret destination')->where('reports.0.reportHidden', false)
            ->where('reports.0.report.espionage.intelligence.name', 'Secret intelligence'));

        $colony->forceFill(['destroyed_at' => now()])->save();
        $this->get(route('fleet.index'))->assertInertia(fn (Assert $page) => $page
            ->where('fleets.0.targetName', null)->where('reports.0.reportHidden', true));
    }

    public function test_fleet_names_and_reports_hide_positions_outside_espionage_range(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 0]);
        $enemy = User::factory()->create(['universe_id' => $universe->id]);
        $origin = $this->planet($user, 8, 'Home');
        $target = $this->planet($enemy, 14, 'Hidden destination');
        $fleet = new Fleet;
        $fleet->forceFill([
            'universe_id' => $universe->id, 'user_id' => $user->id, 'origin_planet_id' => $origin->id,
            'target_planet_id' => $target->id, 'target_galaxy' => 1, 'target_system' => 1, 'target_position' => 14,
            'mission' => 'spy', 'ships' => [], 'status' => 'completed', 'outcome' => 'spy_success',
            'arrives_at' => now()->subHour(), 'returns_at' => now()->subMinutes(30),
            'mission_report' => ['espionage' => ['intelligence' => ['name' => 'Hidden intelligence']]],
        ])->save();
        $activeFleet = new Fleet;
        $activeFleet->forceFill([
            'universe_id' => $universe->id, 'user_id' => $user->id, 'origin_planet_id' => $origin->id,
            'target_planet_id' => $target->id, 'target_galaxy' => 1, 'target_system' => 1, 'target_position' => 14,
            'mission' => 'spy', 'ships' => [], 'status' => 'outbound',
            'arrives_at' => now()->addHour(), 'returns_at' => now()->addHours(2),
            'mission_report' => ['espionage' => ['intelligence' => ['name' => 'Hidden intelligence']]],
        ])->save();

        $response = $this->actingAs($user)->get(route('fleet.index'));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('fleets.0.targetName', null)
            ->where('fleets.0.report', null)
            ->where('reports.0.reportHidden', true)
            ->where('reports.0.report', null));
        $serialized = json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Hidden destination', $serialized);
        $this->assertStringNotContainsString('Hidden intelligence', $serialized);

        $this->assertModelExists($fleet);
        $this->assertModelExists($activeFleet);
    }

    public function test_system_generation_is_stable_and_contains_diverse_bodies_and_moons(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $user->forceFill(['spy_technology_level' => 13])->save();
        $map = app(GalaxyMap::class);
        $first = $map->system($universe, $user, 1, 1, 8);
        $types = [];
        $stars = [];
        $hasMultipleMoons = false;
        $hasAsteroids = false;
        for ($system = 1; $system <= 50; $system++) {
            $generated = $map->system($universe, $user, 1, $system, 8);
            $stars[] = $generated['star'];
            foreach ($generated['slots'] as $slot) {
                if ($slot['kind'] === 'planet') {
                    $types[] = $slot['type'];
                    if (! $hasMultipleMoons && $slot['moons'] > 1) {
                        $this->assertCount($slot['moons'], $slot['naturalMoons']);
                        $this->assertSame(1, $slot['naturalMoons'][0]['orbit']);
                        $this->assertSame(2, $slot['naturalMoons'][1]['orbit']);
                        $hasMultipleMoons = true;
                    }
                } else {
                    $hasAsteroids = true;
                }
            }
        }

        $this->assertSame($first, $map->system($universe, $user, 1, 1, 8));
        $this->assertCount(7, array_unique($types));
        $this->assertGreaterThan(1, count(array_unique($stars)));
        $this->assertTrue($hasMultipleMoons);
        $this->assertTrue($hasAsteroids);
    }

    public function test_system_catalog_provides_stable_related_names_for_stars_planets_and_moons(): void
    {
        $universe = Universe::create(['name' => 'Names', 'slug' => 'celestial-names', 'galaxies' => 2, 'systems_per_galaxy' => 3]);
        $names = app(CelestialNames::class);
        $catalog = $names->forSystem($universe, 1, 3);

        $this->assertDatabaseMissing('universe_system_names', ['universe_id' => $universe->id, 'galaxy' => 1, 'system' => 3]);
        $this->assertSame($catalog, $names->forSystem($universe, 1, 3));
        $this->assertNotSame('', $catalog['starName']);
        $this->assertSame($catalog['starName'].' XIV', $catalog['planetNames'][14]);
        $this->assertSame($catalog['planetNames'][14].'-a', $catalog['moonNames'][14][1]);
        $this->assertSame($catalog['planetNames'][14].'-d', $catalog['moonNames'][14][4]);

        $this->assertSame(6, $names->backfillMissing());
        $this->assertDatabaseCount('universe_system_names', 6);
        $this->assertSame($catalog, $names->forSystem($universe, 1, 3));
        $this->assertSame(0, $names->preGenerate($universe));
        $this->assertSame(0, $names->backfillMissing());
    }

    public function test_galaxy_map_exposes_generated_names_while_preserving_custom_planet_names(): void
    {
        $universe = Universe::create(['name' => 'Names', 'slug' => 'galaxy-names']);
        $user = User::factory()->create(['universe_id' => $universe->id, 'spy_technology_level' => 13]);
        $map = app(GalaxyMap::class);
        $systemNumber = null;
        $system = [];

        for ($candidateSystem = 1; $candidateSystem <= 499; $candidateSystem++) {
            $candidate = $map->system($universe, $user, 1, $candidateSystem, 8);
            if ($candidate['slots'][6]['naturalMoons'] !== []) {
                $systemNumber = $candidateSystem;
                $system = $candidate;
                break;
            }
        }

        $this->assertNotNull($systemNumber);
        $this->assertSame($system['slots'][6]['naturalMoons'][0]['generatedName'], $system['slots'][6]['naturalMoons'][0]['name']);
        $planet = new Planet(['name' => 'My custom world']);
        $planet->forceFill(['universe_id' => $universe->id, 'user_id' => $user->id, 'galaxy' => 1, 'system' => $systemNumber,
            'position' => 8, 'resources_updated_at' => now()])->save();
        $names = app(CelestialNames::class)->forSystem($universe, 1, $systemNumber);

        $system = $map->system($universe, $user, 1, $systemNumber, 8);
        $this->assertSame($names['starName'], $system['starName']);
        $this->assertSame($names['planetNames'][8], $system['slots'][6]['generatedName']);
        $this->assertSame('My custom world', $system['slots'][6]['planet']['name']);
        $this->assertSame('My custom world-a', $system['slots'][6]['naturalMoons'][0]['name']);
        $this->assertSame($names['moonNames'][8][1], $system['slots'][6]['naturalMoons'][0]['generatedName']);

        DB::table('moon_stocks')->insert(['planet_id' => $planet->id, 'orbit' => 1, 'name' => 'My named moon']);
        $system = $map->system($universe, $user, 1, $systemNumber, 8);
        $this->assertSame('My named moon', $system['slots'][6]['naturalMoons'][0]['name']);
        $this->assertSame($names['moonNames'][8][1], $system['slots'][6]['naturalMoons'][0]['generatedName']);
    }

    public function test_completed_spy_research_reveals_the_next_position(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $planet = $this->planet($user, 8, 'Home');
        $planet->forceFill(['laboratory_level' => 3, 'metal' => 1000, 'crystal' => 1000, 'deuterium' => 1000])->save();
        $this->actingAs($user)->post(route('planet.researches.store', $planet), ['technology' => 'spy'])->assertRedirect();
        $queue = ResearchQueue::where('user_id', $user->id)->firstOrFail();
        $this->travelTo($queue->completes_at->addSecond());

        $this->get(route('galaxy.index'))->assertInertia(fn (Assert $page) => $page
            ->where('spyLevel', 1)
            ->where('slots.4.visible', false)->where('slots.5.visible', true)
            ->where('slots.7.visible', true)->where('slots.8.visible', false));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'spy_technology_level' => 1]);
        $this->assertDatabaseMissing('research_queues', ['id' => $queue->id]);
    }

    public function test_old_sensor_level_does_not_increase_galaxy_visibility(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $user->forceFill(['sensor_technology_level' => 13, 'spy_technology_level' => 0])->save();
        $this->planet($user, 8, 'Home');

        $this->actingAs($user)->get(route('galaxy.index'))->assertInertia(fn (Assert $page) => $page
            ->where('spyLevel', 0)->where('slots.5.visible', false)->where('slots.7.visible', false));
    }

    public function test_map_rejects_foreign_planets_and_out_of_range_coordinates(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test', 'galaxies' => 12, 'systems_per_galaxy' => 600]);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $enemy = User::factory()->create(['universe_id' => $universe->id]);
        $this->planet($user, 8, 'Home');
        $foreign = $this->planet($enemy, 9, 'Foreign');

        $this->get(route('galaxy.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('galaxy.index', ['planet' => $foreign->id]))->assertNotFound();
        $this->from(route('galaxy.index'))->get(route('galaxy.index', ['galaxy' => 10]))->assertSessionHasErrors('galaxy');
        $this->from(route('galaxy.index'))->get(route('galaxy.index', ['system' => 500]))->assertSessionHasErrors('system');
        $this->get(route('galaxy.index', ['galaxy' => 9, 'system' => 499]))->assertOk();
    }

    public function test_reserved_positions_with_existing_planets_are_not_silently_overwritten(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $this->planet($user, 8, 'Home');
        $legacy = $this->planet($user, 1, 'Legacy');

        $this->actingAs($user)->get(route('galaxy.index'))->assertStatus(409);
        $legacy->forceFill(['position' => 16])->save();
        $this->get(route('galaxy.index'))->assertStatus(409);
        $this->assertDatabaseHas('planets', ['id' => $legacy->id, 'name' => 'Legacy', 'position' => 16]);
    }

    public function test_concentrations_affect_new_planet_mines_without_changing_existing_planets(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test']);
        $legacyUser = User::factory()->create(['universe_id' => $universe->id]);
        $legacy = $this->planet($legacyUser, 8, 'Legacy');
        $this->assertSame(100, (int) $legacy->fresh()->metal_concentration);
        $newUser = User::factory()->create();
        $this->actingAs($newUser)->post(route('universe.join'), ['universe_id' => $universe->id, 'name' => 'New home'])->assertRedirect()->assertSessionHasNoErrors();
        $profile = User::query()->where('commander_id', $newUser->commander_id)->where('universe_id', $universe->id)->firstOrFail();
        $planet = $profile->planets()->firstOrFail();
        $concentrations = app(GalaxyMap::class)->planetConcentrations($universe, $planet->galaxy, $planet->system, $planet->position);
        $this->assertSame($concentrations['metal'], (int) $planet->metal_concentration);
        $this->assertSame($concentrations['crystal'], (int) $planet->crystal_concentration);
        $this->assertSame($concentrations['deuterium'], (int) $planet->deuterium_concentration);
        $this->actingAs($profile)->get(route('galaxy.index'))->assertInertia(fn (Assert $page) => $page
            ->where('slots.6.resources', $concentrations));

        $planet->forceFill(['metal_mine_level' => 10, 'crystal_mine_level' => 10, 'deuterium_synthesizer_level' => 10])->save();
        $economy = app(PlanetEconomy::class);
        $reference = $planet->replicate();
        $reference->forceFill(['metal_concentration' => 100, 'crystal_concentration' => 100, 'deuterium_concentration' => 100]);
        foreach (['metal', 'crystal', 'deuterium'] as $resource) {
            $this->assertEqualsWithDelta(
                $economy->buildingProduction($reference, $resource) * $concentrations[$resource] / 100,
                $economy->buildingProduction($planet, $resource),
                1.5,
            );
        }
    }

    private function planet(User $user, int $position, string $name): Planet
    {
        $planet = new Planet(['name' => $name]);
        $planet->forceFill([
            'universe_id' => $user->universe_id, 'user_id' => $user->id,
            'galaxy' => 1, 'system' => 1, 'position' => $position, 'resources_updated_at' => now(),
        ])->save();

        return $planet;
    }
}
