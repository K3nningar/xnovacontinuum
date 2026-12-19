<?php

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use App\Services\ArtifactExcavation;
use App\Services\CombatSimulatorService;
use App\Services\ExplorationMissions;
use App\Services\GameModules;
use App\Services\PlanetEconomy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArtifactExcavationTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_draw_reserves_a_distinct_artifact_in_each_universe_and_blocks_repeat_draws(): void
    {
        $this->travelTo(now()->startOfDay());
        [$first] = $this->player();
        $second = User::factory()->create(['universe_id' => $first->universe_id]);
        $this->planet($second, 9, ['excavator_level' => 1]);
        $this->winningDraw();

        $this->actingAs($first)->post(route('artifacts.draw'))->assertSessionHas('artifactResult', 'synchronous_metaflux');
        $this->actingAs($second)->post(route('artifacts.draw'))->assertSessionHas('artifactResult', 'crystallium_9');
        $this->assertDatabaseCount('artifact_holdings', 2);
        $this->post(route('artifacts.draw'))->assertSessionHasErrors('draw');
        $this->assertDatabaseCount('artifact_draws', 2);
    }

    public function test_inventory_displays_only_the_current_profiles_artifact(): void
    {
        [$user] = $this->player();
        $this->hold($user, 'crystallium_9');
        $this->actingAs($user)->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Artifacts/Index')->where('holding', 'crystallium_9')->where('heldElsewhere', false));
        $universe = Universe::create(['name' => 'Second', 'slug' => 'second']);
        $otherProfile = User::factory()->create(['universe_id' => $universe->id, 'commander_id' => $user->commander_id]);
        $this->actingAs($otherProfile)->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page
            ->where('holding', null)->where('heldElsewhere', true));
    }

    public function test_failed_draw_is_daily_across_profiles_and_resets_at_midnight_utc(): void
    {
        $this->travelTo(now()->startOfDay());
        [$user] = $this->player();
        $otherUniverse = Universe::create(['name' => 'Other', 'slug' => 'other']);
        $otherProfile = User::factory()->create(['commander_id' => $user->commander_id, 'universe_id' => $otherUniverse->id]);
        $this->planet($otherProfile, 8, ['excavator_level' => 1]);
        $this->app->instance(ArtifactExcavation::class, new class extends ArtifactExcavation
        {
            protected function random(int $minimum, int $maximum): int
            {
                return $maximum;
            }
        });
        $this->actingAs($user)->post(route('artifacts.draw'))->assertSessionHas('artifactResult', 'nothing');
        $this->actingAs($otherProfile)->post(route('artifacts.draw'))->assertSessionHasErrors('draw');
        $this->travel(1)->days();
        $this->post(route('artifacts.draw'))->assertSessionHas('artifactResult', 'nothing');
    }

    public function test_extension_and_ownership_are_enforced(): void
    {
        [$owner] = $this->player();
        $other = User::factory()->create(['universe_id' => $owner->universe_id]);
        $this->hold($owner, 'crystallium_9');
        $this->actingAs($other)->post(route('artifacts.activate'))->assertSessionHasErrors('artifact');
        DB::table('universe_module_settings')->insert(['universe_id' => $owner->universe_id, 'key' => 'extension.world_of_wonders', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        $this->actingAs($owner)->post(route('artifacts.activate'))->assertSessionHasErrors('artifact');
        $this->assertDatabaseHas('artifact_holdings', ['user_id' => $owner->id]);
    }

    public function test_crystallium_is_permanent_without_retroactive_mine_production(): void
    {
        $this->travelTo(now()->startOfDay());
        [$user, $planet] = $this->player(['metal' => 0, 'metal_mine_level' => 10, 'metal_mine_activity' => 10, 'solar_plant_level' => 15, 'solar_plant_activity' => 10]);
        $economy = app(PlanetEconomy::class);
        $oldRate = $economy->liveResourceSnapshot($planet->fresh())['rates']['metal'];
        $this->hold($user, 'crystallium_9');
        $this->travel(1)->hours();
        $this->actingAs($user)->post(route('artifacts.activate'))->assertSessionHasNoErrors();
        $this->assertSame($oldRate, (int) $planet->fresh()->metal);
        $newRate = $economy->liveResourceSnapshot($planet->fresh())['rates']['metal'];
        $this->assertGreaterThan($oldRate, $newRate);
        $this->travel(1)->hours();
        $economy->materialize($planet->fresh());
        $this->assertSame($oldRate + $newRate, (int) $planet->fresh()->metal);
        $this->assertDatabaseMissing('artifact_holdings', ['user_id' => $user->id]);
        $this->assertDatabaseHas('artifact_effects', ['user_id' => $user->id, 'artifact_key' => 'crystallium_9']);
    }

    public function test_metaflux_delivers_an_owned_fleet_and_preserves_return_time(): void
    {
        $this->travelTo(now()->startOfDay());
        [$user, $home] = $this->player(['unit_202' => 1, 'metal' => 1000, 'deuterium' => 500]);
        $target = $this->planet($user, 9);
        $this->actingAs($user)->post(route('planet.missions.store', $home), ['mission' => 'transport', 'galaxy' => 1, 'system' => 1, 'position' => 9, 'ships' => [202 => 1], 'cargo' => ['metal' => 100]])->assertSessionHasNoErrors();
        $fleet = Fleet::firstOrFail();
        $returnSeconds = (int) $fleet->arrives_at->diffInSeconds($fleet->returns_at);
        $this->hold($user, 'synchronous_metaflux');
        $this->post(route('artifacts.activate'), ['fleet' => $fleet->id])->assertSessionHasNoErrors();
        $this->assertSame('returning', $fleet->fresh()->status);
        $this->assertSame(600, (int) $target->fresh()->metal);
        $this->assertSame(now()->addSeconds($returnSeconds)->toDateTimeString(), $fleet->fresh()->returns_at->toDateTimeString());
        $this->assertDatabaseMissing('artifact_holdings', ['user_id' => $user->id]);
    }

    public function test_metaflux_cannot_accelerate_another_players_fleet(): void
    {
        [$user] = $this->player();
        $other = User::factory()->create(['universe_id' => $user->universe_id]);
        $fleet = Fleet::create(['universe_id' => $user->universe_id, 'user_id' => $other->id, 'mission' => 'transport', 'ships' => [202 => 1], 'status' => 'outbound', 'arrives_at' => now()->addHour()]);
        $this->hold($user, 'synchronous_metaflux');
        $this->actingAs($user)->post(route('artifacts.activate'), ['fleet' => $fleet->id])->assertSessionHasErrors('fleet');
        $this->assertSame('outbound', $fleet->fresh()->status);
        $this->assertDatabaseHas('artifact_holdings', ['user_id' => $user->id]);
    }

    public function test_pyroplasma_requires_an_owned_eligible_ship_and_cannot_be_applied_twice(): void
    {
        [$user, $planet] = $this->player(['unit_214' => 1]);
        $this->hold($user, 'pyroplasma_nova');
        $this->actingAs($user)->post(route('artifacts.activate'), ['ship' => 'light_fighter'])->assertSessionHasErrors('ship');
        $this->post(route('artifacts.activate'), ['ship' => 'deathstar'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('artifact_effects', ['user_id' => $user->id, 'artifact_key' => 'pyroplasma_nova', 'target' => 'deathstar']);
        $this->hold($user, 'pyroplasma_nova');
        $this->post(route('artifacts.activate'), ['ship' => 'deathstar'])->assertSessionHasErrors('ship');
        $this->assertDatabaseHas('artifact_holdings', ['user_id' => $user->id]);
    }

    public function test_shield_schematic_changes_only_the_selected_side_and_ship_type(): void
    {
        config(['combat.max_rounds' => 1, 'combat.units' => [
            204 => ['key' => 'light_fighter', 'attack' => 101, 'shield' => 0, 'hull' => 1000, 'rapid_fire' => []],
            214 => ['key' => 'deathstar', 'attack' => 0, 'shield' => 100, 'hull' => 1, 'rapid_fire' => []],
        ]]);
        $technology = ['weapons' => 0, 'shields' => 0, 'armour' => 0];
        $attacker = ['fleet' => [204 => 1], 'technologies' => $technology];
        $defender = ['fleet' => [214 => 1], 'technologies' => $technology];
        $simulator = app(CombatSimulatorService::class);
        $this->assertSame('attacker', $simulator->simulate($attacker, $defender, 1)['winner']);
        $defender['shieldSchematics'] = ['deathstar'];
        $this->assertSame('draw', $simulator->simulate($attacker, $defender, 1)['winner']);
    }

    public function test_defenders_schematic_is_used_by_real_fleet_combat(): void
    {
        [$attacker, $home] = $this->player(['unit_204' => 1, 'deuterium' => 1000]);
        $attacker->forceFill(['spy_technology_level' => 1])->save();
        $defender = User::factory()->create(['universe_id' => $attacker->universe_id]);
        $target = $this->planet($defender, 9, ['unit_214' => 1]);
        DB::table('artifact_effects')->insert(['user_id' => $defender->id, 'universe_id' => $defender->universe_id, 'artifact_key' => 'pyroplasma_nova', 'target' => 'deathstar', 'created_at' => now(), 'updated_at' => now()]);
        config(['combat.max_rounds' => 1, 'combat.units' => [
            204 => ['key' => 'light_fighter', 'type' => 'ships', 'attack' => 101, 'shield' => 0, 'hull' => 1000, 'rapid_fire' => []],
            214 => ['key' => 'deathstar', 'type' => 'ships', 'attack' => 0, 'shield' => 100, 'hull' => 1, 'rapid_fire' => []],
        ]]);
        $this->actingAs($attacker)->post(route('planet.missions.store', $home), ['mission' => 'attack', 'galaxy' => 1, 'system' => 1, 'position' => 9, 'ships' => [204 => 1]])->assertSessionHasNoErrors();
        $fleet = Fleet::firstOrFail();
        $this->travelTo($fleet->arrives_at->addSecond());
        app(ExplorationMissions::class)->processDue();
        $this->assertSame(1, (int) $target->fresh()->unit_214);
        $this->assertSame('draw', $fleet->fresh()->combat_report['winner']);
    }

    private function winningDraw(): void
    {
        $this->app->instance(ArtifactExcavation::class, new class extends ArtifactExcavation
        {
            protected function random(int $minimum, int $maximum): int
            {
                return $minimum;
            }
        });
    }

    private function hold(User $user, string $key): void
    {
        DB::table('artifact_holdings')->insert(['commander_id' => $user->commander_id, 'user_id' => $user->id, 'universe_id' => $user->universe_id, 'artifact_key' => $key, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function player(array $attributes = []): array
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => fake()->unique()->slug()]);
        $user = User::factory()->create(['universe_id' => $universe->id]);

        return [$user, $this->planet($user, 8, ['excavator_level' => 1, ...$attributes])];
    }

    private function planet(User $user, int $position, array $attributes = []): Planet
    {
        $planet = new Planet(['name' => 'Test planet']);
        $planet->forceFill(['user_id' => $user->id, 'universe_id' => $user->universe_id, 'galaxy' => 1, 'system' => 1, 'position' => $position, 'fields' => 163, 'resources_updated_at' => now(), ...$attributes]);
        $planet->save();

        return $planet;
    }
}
