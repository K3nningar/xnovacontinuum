<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.4.1-alpha
 * Revision : 34ddc84
 * Description : Tests the application's MoonLogisticsTest behavior.
 */

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use App\Services\ExplorationMissions;
use App\Services\GalaxyMap;
use App\Services\GameModules;
use App\Services\MoonEconomy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MoonLogisticsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_disabled_extension_blocks_lunar_gate_and_hides_lunar_units_without_deleting_them(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $economy = app(MoonEconomy::class);
        $economy->stock($planet, ['orbit' => 1]);
        $economy->stock($planet, ['orbit' => 2]);
        DB::table('moon_stocks')->where('planet_id', $planet->id)->update(['jump_gate_level' => 1]);
        $economy->setShips($planet, 1, [216 => 1, 202 => 2]);
        DB::table('universe_module_settings')->insert(['universe_id' => $user->universe_id, 'key' => 'extension.imperial_fleet', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        $this->actingAs($user)->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertInertia(fn (Assert $page) => $page->missing('moonFleet.216')->where('moonFleet.202', 2));
        try {
            $economy->moveShips($user, $planet, 1, 2, [216 => 1]);
            $this->fail('Disabled extension unit passed the jump gate.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ships', $exception->errors());
        }
        $this->assertSame(1, $economy->ships($planet, 1)[216]);
    }

    public function test_cancelled_extension_fleet_returns_ships_and_cargo_to_the_origin_moon(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $colony = new Planet(['name' => 'Colony']);
        $colony->forceFill(['universe_id' => $user->universe_id, 'user_id' => $user->id, 'galaxy' => 1,
            'system' => $planet->system, 'position' => 9, 'resources_updated_at' => now()])->save();
        $economy = app(MoonEconomy::class);
        $economy->stock($planet, ['orbit' => 1]);
        $economy->setShips($planet, 1, [202 => 1, 216 => 1]);
        $economy->setResources($planet, 1, ['metal' => 500, 'crystal' => 0, 'deuterium' => 10000]);
        $fleet = app(ExplorationMissions::class)->send($user, $planet, 'transport', 1, $planet->system, 9,
            [202 => 1, 216 => 1], ['origin_target_type' => 'moon', 'origin_moon_orbit' => 1, 'cargo' => ['metal' => 100]]);
        DB::table('universe_module_settings')->insert(['universe_id' => $user->universe_id, 'key' => 'extension.imperial_fleet', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        $this->travelTo($fleet->returns_at->addSecond());
        app(ExplorationMissions::class)->processDue();
        $this->assertSame('completed', $fleet->fresh()->status);
        $this->assertSame([202 => 1, 216 => 1], $economy->ships($planet, 1));
        $this->assertSame(500, $economy->resources($planet, 1)['metal']);
    }

    public function test_natural_moons_are_individually_accessible_only_to_the_planet_owner(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $other = User::factory()->create(['universe_id' => $user->universe_id]);
        $url = route('moon.show', ['planet' => $planet->id, 'orbit' => 1]);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->actingAs($user)->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Moon/Show')->where('moon.orbit', 1)->where('moon.deuterium', 0));
        $this->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 2]))->assertOk();
        $this->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 5]))->assertNotFound();
    }

    public function test_moons_can_be_renamed_without_changing_other_moons_or_planets(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $first = app(MoonEconomy::class)->stock($planet, ['orbit' => 1]);
        $second = app(MoonEconomy::class)->stock($planet, ['orbit' => 2]);
        DB::table('moon_stocks')->where('id', $first->id)->update(['name' => 'First Moon']);
        DB::table('moon_stocks')->where('id', $second->id)->update(['name' => 'Second Moon']);
        $url = route('moon.rename', ['planet' => $planet->id, 'orbit' => 1]);

        $this->actingAs($user)->patch($url, ['name' => 'Asteria'])
            ->assertRedirect(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertSessionHasNoErrors();
        $this->get(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('moon.name', 'Asteria'));
        $this->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('moon.name', 'Asteria'));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('planets.0.moons.0.name', 'Asteria'));

        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 1, 'name' => 'Asteria']);
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 2, 'name' => 'Second Moon']);
        $this->assertSame('Home', $planet->fresh()->name);
    }

    public function test_default_moon_names_follow_planet_renames_without_changing_custom_names(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $map = app(GalaxyMap::class);
        $originalName = $map->ownedMoon($user, $planet, 1)['generatedName'];
        $this->assertSame('Home-a', $map->ownedMoon($user, $planet, 1)['name']);
        $this->assertSame('Home-b', $map->ownedMoon($user, $planet, 2)['name']);

        $stock = app(MoonEconomy::class)->stock($planet, ['orbit' => 2]);
        DB::table('moon_stocks')->where('id', $stock->id)->update(['phalanx_level' => 1]);

        $this->actingAs($user)->patch(route('planet.rename', $planet), ['name' => 'Nouvelle Planete'])
            ->assertSessionHasNoErrors();
        $planet->refresh();
        $this->assertSame('Nouvelle Planete-a', $map->ownedMoon($user, $planet, 1)['name']);
        $this->assertSame('Nouvelle Planete-b', $map->ownedMoon($user, $planet, 2)['name']);
        $this->assertSame($originalName, $map->ownedMoon($user, $planet, 1)['generatedName']);

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('planets.0.moons.0.name', 'Nouvelle Planete-a')
            ->where('planets.0.moons.1.name', 'Nouvelle Planete-b'));
        $this->get(route('galaxy.index'))->assertInertia(fn (Assert $page) => $page
            ->where('slots.6.naturalMoons.0.name', 'Nouvelle Planete-a')
            ->where('slots.6.naturalMoons.1.name', 'Nouvelle Planete-b'));
        $this->get(route('fleet.index'))->assertInertia(fn (Assert $page) => $page
            ->where('planets.0.moons.0.name', 'Nouvelle Planete-a')
            ->where('planets.0.moons.1.name', 'Nouvelle Planete-b'));
        $this->get(route('moon.show', ['planet' => $planet, 'orbit' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('moon.name', 'Nouvelle Planete-b'));
        $this->get(route('moon.buildings', ['planet' => $planet, 'orbit' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('moon.name', 'Nouvelle Planete-b'));
        $this->get(route('moon.phalanx', ['planet' => $planet, 'orbit' => 2]))
            ->assertInertia(fn (Assert $page) => $page->where('moon.name', 'Nouvelle Planete-b'));

        $this->get(route('moon.buildings', ['planet' => $planet, 'orbit' => 1]))->assertOk();
        $this->patch(route('moon.rename', ['planet' => $planet, 'orbit' => 1]), ['name' => 'Asteria'])
            ->assertSessionHasNoErrors();
        $this->patch(route('planet.rename', $planet), ['name' => 'Autre Planete'])->assertSessionHasNoErrors();
        $planet->refresh();
        $this->assertSame('Asteria', $map->ownedMoon($user, $planet, 1)['name']);
        $this->assertSame('Autre Planete-b', $map->ownedMoon($user, $planet, 2)['name']);
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 1, 'name' => 'Asteria']);
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 2, 'name' => null]);

        $other = User::factory()->create(['universe_id' => $user->universe_id, 'spy_technology_level' => 13]);
        $slot = $map->system($planet->universe, $other, (int) $planet->galaxy, (int) $planet->system, (int) $planet->position)['slots'][6];
        $this->assertSame('Asteria', $slot['naturalMoons'][0]['name']);
        $this->assertSame('Autre Planete-b', $slot['naturalMoons'][1]['name']);
    }

    public function test_moons_reject_invalid_and_foreign_names(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $other = User::factory()->create(['universe_id' => $user->universe_id]);
        $url = route('moon.rename', ['planet' => $planet->id, 'orbit' => 1]);

        $this->patch($url, ['name' => 'Asteria'])->assertRedirect(route('login'));
        $this->actingAs($other)->patch($url, ['name' => 'Asteria'])->assertNotFound();
        $this->actingAs($user)->from(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 1]))
            ->patch($url, ['name' => '<script>'])->assertSessionHasErrors('name');
        $this->actingAs($user)->patch(route('moon.rename', ['planet' => $planet->id, 'orbit' => 5]), ['name' => 'Asteria'])->assertNotFound();
    }

    public function test_moon_stocks_are_separate_from_planet_stocks_and_the_lunar_building_menu_is_scoped(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $planet->forceFill(['metal' => 9000, 'crystal' => 8000, 'deuterium' => 7000])->save();
        DB::table('moon_stocks')->insert([
            ['planet_id' => $planet->id, 'orbit' => 1, 'metal' => 100, 'crystal' => 200, 'deuterium' => 300, 'created_at' => now(), 'updated_at' => now()],
            ['planet_id' => $planet->id, 'orbit' => 2, 'metal' => 400, 'crystal' => 500, 'deuterium' => 600, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($user)->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('moon.metal', 100)->where('moon.crystal', 200)->where('moon.deuterium', 300));
        $this->get(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Moon/Buildings')
                ->where('moon.orbit', 2)->where('moon.metal', 400)->where('moon.crystal', 500)->where('moon.deuterium', 600)
                ->has('moonEconomy.buildings', 4)
                ->where('moonEconomy.buildings.0.key', 'moon_base')
                ->where('moonEconomy.buildings.0.code', 'moon_base')
                ->where('moonEconomy.buildings.1.key', 'phalanx')
                ->where('moonEconomy.buildings.1.code', 'phalanx')
                ->where('moonEconomy.buildings.2.key', 'jump_gate')
                ->where('moonEconomy.buildings.3.key', 'missile_silo'));
        $this->get(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 5]))->assertNotFound();
        $this->assertSame([9000, 8000, 7000], [
            (int) $planet->fresh()->metal, (int) $planet->fresh()->crystal, (int) $planet->fresh()->deuterium,
        ]);
    }

    public function test_fleets_deliver_and_retrieve_resources_from_a_single_moon_without_duplication(): void
    {
        $this->travelTo(now()->startOfSecond());
        [$user, $planet] = $this->playerWithMoons();
        $url = route('moon.transfer', ['planet' => $planet->id, 'orbit' => 1]);
        $show = route('moon.show', ['planet' => $planet->id, 'orbit' => 1]);
        $payload = ['direction' => 'deposit', 'resource' => 'deuterium', 'amount' => 1000, 'ships' => [202 => 1]];
        $this->actingAs($user)->post($url, $payload)->assertRedirect($show);
        $this->assertSame(8999, (int) $planet->fresh()->deuterium);
        $this->assertSame(1, (int) $planet->fresh()->unit_202);
        $fleet = Fleet::firstOrFail();
        $this->travelTo($fleet->arrives_at->addSecond());
        $this->get($show)->assertInertia(fn (Assert $page) => $page->where('moon.deuterium', 1000));
        $this->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 2]))->assertInertia(fn (Assert $page) => $page->where('moon.deuterium', 0));
        $this->travelTo($fleet->returns_at->addSecond());
        $this->get($show)->assertOk();
        $this->assertSame(2, (int) $planet->fresh()->unit_202);

        $payload['direction'] = 'withdraw';
        $payload['amount'] = 400;
        $this->post($url, $payload)->assertRedirect($show);
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 1, 'deuterium' => 600]);
        $this->assertSame(8998, (int) $planet->fresh()->deuterium);
        $return = Fleet::where('mission', 'moon_withdraw')->firstOrFail();
        $this->travelTo($return->returns_at->addSecond());
        $this->get($show)->assertOk();
        $this->assertSame(9398, (int) $planet->fresh()->deuterium);
        $this->assertSame(2, (int) $planet->fresh()->unit_202);
        $this->get($show)->assertOk();
        $this->assertSame(9398, (int) $planet->fresh()->deuterium);
    }

    public function test_invalid_transfers_do_not_reserve_resources_or_ships(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $url = route('moon.transfer', ['planet' => $planet->id, 'orbit' => 1]);
        $show = route('moon.show', ['planet' => $planet->id, 'orbit' => 1]);
        $this->actingAs($user)->from($show)->post($url, ['direction' => 'deposit', 'resource' => 'metal', 'amount' => 5001, 'ships' => [202 => 1]])->assertSessionHasErrors('ships');
        $this->from($show)->post($url, ['direction' => 'withdraw', 'resource' => 'metal', 'amount' => 1, 'ships' => [202 => 1]])->assertSessionHasErrors('amount');
        $this->from($show)->post($url, ['direction' => 'deposit', 'resource' => 'energy', 'amount' => 1, 'ships' => [202 => 1]])->assertSessionHasErrors('resource');
        $this->assertSame(2, (int) $planet->fresh()->unit_202);
        $this->assertSame(10000, (int) $planet->fresh()->deuterium);
        $this->assertDatabaseCount('fleets', 0);
    }

    public function test_lunar_buildings_restore_base_fields_and_enforce_phalanx_requirements(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $stock = app(MoonEconomy::class)->stock($planet, ['orbit' => 1]);
        DB::table('moon_stocks')->where('id', $stock->id)->update(['metal' => 100000, 'crystal' => 100000, 'deuterium' => 100000]);
        $url = route('moon.buildings.upgrade', ['planet' => $planet->id, 'orbit' => 1]);

        $this->actingAs($user)->post($url, ['building' => 'phalanx'])->assertSessionHasErrors('building');
        $response = $this->post($url, ['building' => 'moon_base']);
        $response->assertRedirect();
        $this->assertDatabaseHas('fleets', ['origin_planet_id' => $planet->id, 'mission' => 'moon_building']);
        $this->assertDatabaseHas('moon_building_queues', [
            'planet_id' => $planet->id, 'orbit' => 1, 'building_key' => 'moon_base', 'position' => 1,
        ]);

        $order = Fleet::where('origin_planet_id', $planet->id)->where('mission', 'moon_building')->firstOrFail();
        DB::table('moon_stocks')->where('planet_id', $planet->id)->where('orbit', 1)->update(['metal' => 100000, 'crystal' => 100000, 'deuterium' => 100000]);
        $this->travelTo($order->arrives_at->addSecond());
        app(ExplorationMissions::class)->processDue();
        $this->get(route('moon.show', ['planet' => $planet->id, 'orbit' => 1]))->assertInertia(fn (Assert $page) => $page
            ->where('moonEconomy.buildings.0.level', 1)->where('moonEconomy.fields.max', 5));

        $this->post($url, ['building' => 'phalanx'])->assertRedirect();
        $this->assertDatabaseHas('fleets', ['origin_planet_id' => $planet->id, 'mission' => 'moon_building', 'status' => 'outbound']);
    }

    public function test_lunar_queue_uses_building_keys_for_projected_prerequisites(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $stock = app(MoonEconomy::class)->stock($planet, ['orbit' => 1]);
        DB::table('moon_stocks')->where('id', $stock->id)->update([
            'metal' => 100000, 'crystal' => 100000, 'deuterium' => 100000, 'max_fields' => 5,
        ]);
        $url = route('moon.buildings.upgrade', ['planet' => $planet->id, 'orbit' => 1]);

        $this->actingAs($user)->post($url, ['building' => 'moon_base'])->assertSessionHasNoErrors();
        $this->post($url, ['building' => 'phalanx'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('moon_building_queues', ['planet_id' => $planet->id, 'building_key' => 'phalanx', 'position' => 2]);
        $this->get(route('moon.buildings', ['planet' => $planet->id, 'orbit' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('moonEconomy.queue.0.code', 'moon_base')
                ->where('moonEconomy.queue.1.code', 'phalanx'));
    }

    public function test_lunar_missile_silo_requires_a_base_and_builds_on_the_selected_moon(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $economy = app(MoonEconomy::class);
        $first = $economy->stock($planet, ['orbit' => 1]);
        $economy->stock($planet, ['orbit' => 2]);
        DB::table('moon_stocks')->where('id', $first->id)->update([
            'metal' => 100000, 'crystal' => 100000, 'deuterium' => 100000, 'max_fields' => 5,
        ]);
        $url = route('moon.buildings.upgrade', ['planet' => $planet->id, 'orbit' => 1]);

        $this->actingAs($user)->post($url, ['building' => 'missile_silo'])->assertSessionHasErrors('building');
        $this->post($url, ['building' => 'moon_base'])->assertSessionHasNoErrors();
        $this->post($url, ['building' => 'missile_silo'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('moon_building_queues', [
            'planet_id' => $planet->id, 'orbit' => 1, 'building_key' => 'missile_silo', 'building_code' => 44,
            'cost_metal' => 20000, 'cost_crystal' => 20000, 'cost_deuterium' => 1000, 'position' => 2,
        ]);

        $completion = DB::table('moon_building_queues')->where('planet_id', $planet->id)->where('building_key', 'missile_silo')->value('completes_at');
        $this->travelTo(Carbon::parse($completion)->addSecond());
        $economy->complete($planet, 1);

        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 1, 'missile_silo_level' => 1]);
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 2, 'missile_silo_level' => 0]);
    }

    public function test_moon_resources_cannot_be_reserved_twice_or_by_another_player(): void
    {
        [$user, $planet] = $this->playerWithMoons();
        $other = User::factory()->create(['universe_id' => $user->universe_id]);
        DB::table('moon_stocks')->insert(['planet_id' => $planet->id, 'orbit' => 1, 'metal' => 1000, 'crystal' => 0, 'deuterium' => 0]);
        $url = route('moon.transfer', ['planet' => $planet->id, 'orbit' => 1]);
        $payload = ['direction' => 'withdraw', 'resource' => 'metal', 'amount' => 700, 'ships' => [202 => 1]];
        $this->actingAs($other)->post($url, $payload)->assertNotFound();
        $this->actingAs($user)->post($url, $payload)->assertRedirect();
        $payload['amount'] = 400;
        $this->from(route('moon.show', ['planet' => $planet->id, 'orbit' => 1]))->post($url, $payload)->assertSessionHasErrors('amount');
        $this->assertDatabaseHas('moon_stocks', ['planet_id' => $planet->id, 'orbit' => 1, 'metal' => 300]);
        $this->assertDatabaseCount('fleets', 1);
        $this->assertSame(1, (int) $planet->fresh()->unit_202);
    }

    public function test_jump_gate_transfers_work_in_both_orbit_directions(): void
    {
        $this->freezeSecond();
        [$user, $planet] = $this->playerWithMoons();
        $economy = app(MoonEconomy::class);
        $economy->stock($planet, ['orbit' => 1]);
        $economy->stock($planet, ['orbit' => 2]);
        DB::table('moon_stocks')->where('planet_id', $planet->id)->update(['jump_gate_level' => 1]);
        $economy->setShips($planet, 2, [202 => 3]);

        $economy->moveShips($user, $planet, 2, 1, [202 => 2]);
        $this->assertSame(2, $economy->ships($planet, 1)[202]);
        $this->assertSame(1, $economy->ships($planet, 2)[202]);

        $this->travel(1)->hour();
        $economy->moveShips($user, $planet, 1, 2, [202 => 1]);
        $this->assertSame(1, $economy->ships($planet, 1)[202]);
        $this->assertSame(2, $economy->ships($planet, 2)[202]);
    }

    private function playerWithMoons(): array
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => fake()->unique()->slug()]);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $user->forceFill(['spy_technology_level' => 13])->save();
        $system = null;
        for ($candidate = 1; $candidate <= 499; $candidate++) {
            $slot = app(GalaxyMap::class)->system($universe, $user, 1, $candidate, 8)['slots'][6];
            if ($slot['moons'] >= 2) {
                $system = $candidate;
                break;
            }
        }
        $user->forceFill(['spy_technology_level' => 0])->save();
        $this->assertNotNull($system);
        $planet = new Planet(['name' => 'Home']);
        $planet->forceFill(['universe_id' => $universe->id, 'user_id' => $user->id, 'galaxy' => 1, 'system' => $system,
            'position' => 8, 'unit_202' => 2, 'deuterium' => 10000, 'resources_updated_at' => now()])->save();

        return [$user, $planet];
    }
}
