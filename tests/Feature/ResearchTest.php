<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Tests the application's ResearchTest behavior.
 */

namespace Tests\Feature;

use App\Models\Planet;
use App\Models\ResearchQueue;
use App\Models\Universe;
use App\Models\User;
use App\Services\ResearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_catalog_requires_authentication_and_is_scoped_to_owned_planets(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 1, 'crystal' => 1000, 'deuterium' => 500]);
        $otherPlanet = $this->createPlanet(['laboratory_level' => 1]);

        $this->get(route('research.index'))->assertRedirect(route('login'));
        $this->actingAs($planet->user)->get(route('research.index', ['planet' => $otherPlanet->id]))->assertRedirect(route('dashboard'));
        $this->actingAs($planet->user)->get(route('research.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Research/Index')
                ->where('selectedPlanetId', $planet->id)
                ->where('planets.0.metal', 500)
                ->where('planets.0.crystal', 1000)
                ->where('planets.0.deuterium', 500)
                ->has('researches', 16)
                ->where('researches.5.key', 'energy')->where('researches.5.cost.crystal', 800)
                ->where('researches.5.duration', 720)
                ->where('researches.2.key', 'weapons')->where('researches.3.key', 'shield')->where('researches.4.key', 'defence')
                ->where('researches.0.rarity', 'remarkable')->where('researches.3.rarity', 'exceptional')
                ->where('researches.4.rarity', 'remarkable')->where('researches.15.rarity', 'mythic')
                ->where('researches.5.canResearch', true)->where('researches.0.canResearch', false)
                ->where('activeResearch', null));
    }

    public function test_technology_tree_has_its_own_page_and_uses_the_selected_owned_planet(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 1, 'crystal' => 1000, 'deuterium' => 500]);

        $otherPlanet = $this->createPlanet();

        $this->get(route('research.tree'))->assertRedirect(route('login'));
        $this->actingAs($planet->user)->get(route('research.tree', ['planet' => $otherPlanet->id]))
            ->assertRedirect(route('dashboard'));
        $this->actingAs($planet->user)->get(route('research.tree', ['planet' => $planet->id]))
            ->assertInertia(fn (Assert $page) => $page->component('Research/TechnologyGraph')
                ->where('selectedPlanetId', $planet->id)
                ->where('planets.0.id', $planet->id)
                ->has('researches', 16)
                ->where('researches.5.key', 'energy')
                ->where('researches.5.requirements.0.key', 'laboratory_level')
                ->has('treeElements', 75)
                ->where('treeElements.0.id', 'building:metal')
                ->where('treeElements.0.rarity', 'ordinary')
                ->where('treeElements.7.id', 'building:defence_center')
                ->where('treeElements.14.id', 'building:alliance_depot')
                ->where('treeElements.14.rarity', 'epic')
                ->where('treeElements.16.id', 'research:spy')
                ->where('treeElements.16.rarity', 'remarkable')
                ->where('treeElements.32.id', 'ship:small_cargo')
                ->where('treeElements.32.rarity', 'ordinary')
                ->where('treeElements.48.id', 'defence:rocket_launcher')
                ->where('treeElements.48.rarity', 'ordinary')
                ->where('treeElements.48.requirements.0.code', 'building:defence_center')
                ->where('treeElements.59.id', 'officer:geologist')
                ->where('treeElements.74.id', 'officer:merchant')
                ->where('treeElements.59.rarity', 'remarkable')
                ->where('treeElements.4.requirements.0.code', 'building:deuterium')
                ->where('treeElements.6.requirements.0.code', 'building:robot_factory')
                ->where('treeElements.32.kind', 'ship')
                ->where('treeElements.59.kind', 'officer')
                ->where('activeResearch', null));
    }

    public function test_obsolete_sensor_research_cannot_be_started_but_pending_research_can_be_cancelled(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 3, 'metal' => 1000]);
        $this->actingAs($planet->user)->from(route('research.index'))
            ->post(route('planet.researches.store', $planet), ['technology' => 'sensors'])->assertSessionHasErrors('technology');
        ResearchQueue::create(['universe_id' => $planet->universe_id, 'user_id' => $planet->user_id,
            'planet_id' => $planet->id, 'technology_key' => 'sensors', 'technology_code' => 107,
            'target_level' => 1, 'cost_metal' => 200, 'cost_crystal' => 400, 'cost_deuterium' => 200,
            'completes_at' => now()->addHour()]);

        $this->get(route('research.index'))->assertInertia(fn (Assert $page) => $page
            ->has('researches', 16)->where('activeResearch.technologyKey', 'sensors'));
        $this->delete(route('researches.destroy'))->assertRedirect(route('research.index'));
        $this->assertDatabaseCount('research_queues', 0);
        $this->assertSame(1200, $planet->fresh()->metal);
    }

    public function test_due_research_completes_for_a_commander_even_when_another_universe_profile_is_active(): void
    {
        $first = $this->createPlanet();
        $account = User::factory()->create([
            'email' => 'research-account@example.test',
            'commander_id' => $first->user->commander_id,
        ]);
        $secondUniverse = Universe::create(['name' => 'Second universe', 'slug' => 'second-universe']);
        $secondProfile = new User;
        $secondProfile->name = 'Second profile';
        $secondProfile->email = null;
        $secondProfile->password = 'password';
        $secondProfile->forceFill([
            'commander_id' => $first->user->commander_id,
            'universe_id' => $secondUniverse->id,
        ])->save();
        $secondProfile->forceFill(['energy_technology_level' => 2])->save();
        DB::table('commander_profiles')->insert([
            ['commander_id' => $account->commander_id, 'profile_user_id' => $first->user_id, 'universe_id' => $first->universe_id, 'created_at' => now(), 'updated_at' => now()],
            ['commander_id' => $account->commander_id, 'profile_user_id' => $secondProfile->id, 'universe_id' => $secondUniverse->id, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $secondPlanet = new Planet(['name' => 'Second Prime']);
        $secondPlanet->forceFill([
            'universe_id' => $secondUniverse->id,
            'user_id' => $secondProfile->id,
            'galaxy' => 1,
            'system' => 1,
            'position' => 8,
            'resources_updated_at' => now(),
        ])->save();
        $queue = ResearchQueue::create([
            'universe_id' => $secondUniverse->id,
            'user_id' => $secondProfile->id,
            'planet_id' => $secondPlanet->id,
            'technology_key' => 'energy',
            'technology_code' => 113,
            'target_level' => 3,
            'cost_metal' => 0,
            'cost_crystal' => 800,
            'cost_deuterium' => 400,
            'completes_at' => now()->subSecond(),
        ]);

        app(ResearchService::class)->completeDue();

        $this->assertSame(3, $secondProfile->fresh()->energy_technology_level);
        $this->assertSame(0, $first->user->fresh()->energy_technology_level);
        $this->assertDatabaseMissing('research_queues', ['id' => $queue->id]);
    }

    public function test_existing_sensor_research_can_complete_without_changing_spy_level(): void
    {
        $planet = $this->createPlanet();
        ResearchQueue::create(['universe_id' => $planet->universe_id, 'user_id' => $planet->user_id,
            'planet_id' => $planet->id, 'technology_key' => 'sensors', 'technology_code' => 107,
            'target_level' => 2, 'cost_metal' => 200, 'cost_crystal' => 400, 'cost_deuterium' => 200,
            'completes_at' => now()->subSecond()]);

        $this->actingAs($planet->user)->get(route('research.index'))->assertOk();
        $this->assertDatabaseHas('users', ['id' => $planet->user_id, 'sensor_technology_level' => 2, 'spy_technology_level' => 0]);
        $this->assertDatabaseCount('research_queues', 0);
    }

    public function test_commander_can_start_research_and_pay_legacy_costs(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 1, 'metal' => 1000, 'crystal' => 2000, 'deuterium' => 1000]);

        $this->actingAs($planet->user)->post(route('planet.researches.store', $planet), ['technology' => 'energy'])
            ->assertRedirect(route('research.index', ['planet' => $planet->id]));

        $this->assertDatabaseHas('research_queues', ['user_id' => $planet->user_id, 'planet_id' => $planet->id,
            'technology_key' => 'energy', 'technology_code' => 113, 'target_level' => 1, 'cost_crystal' => 800, 'cost_deuterium' => 400]);
        $this->assertSame(1000, $planet->fresh()->metal);
        $this->assertSame(1200, $planet->fresh()->crystal);
        $this->assertSame(600, $planet->fresh()->deuterium);
    }

    public function test_canonical_research_keys_are_stored_and_legacy_queues_complete_by_technology_code(): void
    {
        $planet = $this->createPlanet([
            'laboratory_level' => 6,
            'metal' => 100000,
            'crystal' => 100000,
            'deuterium' => 100000,
        ]);
        $planet->user->forceFill(['energy_technology_level' => 3])->save();

        foreach ([['weapons', 109], ['shield', 110], ['defence', 111]] as [$key, $code]) {
            $this->actingAs($planet->user)->post(route('planet.researches.store', $planet), ['technology' => $key])
                ->assertRedirect(route('research.index', ['planet' => $planet->id]));
            $this->assertDatabaseHas('research_queues', [
                'user_id' => $planet->user_id,
                'technology_key' => $key,
                'technology_code' => $code,
            ]);
            ResearchQueue::query()->where('user_id', $planet->user_id)->delete();
        }

        foreach ([
            ['military', 109, 'weapons', 'military_technology_level'],
            ['defence', 110, 'shield', 'defence_technology_level'],
            ['shield', 111, 'defence', 'shield_technology_level'],
        ] as [$legacyKey, $code, $canonicalKey, $column]) {
            $queue = ResearchQueue::create([
                'universe_id' => $planet->universe_id,
                'user_id' => $planet->user_id,
                'planet_id' => $planet->id,
                'technology_key' => $legacyKey,
                'technology_code' => $code,
                'target_level' => 1,
                'cost_metal' => 0,
                'cost_crystal' => 0,
                'cost_deuterium' => 0,
                'completes_at' => now()->subSecond(),
            ]);

            $service = app(ResearchService::class);
            $this->assertSame($canonicalKey, $service->queueTechnologyKey($queue));
            $service->complete($planet->user);
            $this->assertSame(1, (int) $planet->user->fresh()->{$column});
        }
    }

    public function test_research_rejects_missing_prerequisites_and_insufficient_resources_without_charging(): void
    {
        $planet = $this->createPlanet(['metal' => 100, 'crystal' => 50, 'laboratory_level' => 0]);
        $this->actingAs($planet->user)->from(route('research.index'))
            ->post(route('planet.researches.store', $planet), ['technology' => 'energy'])->assertSessionHasErrors('technology');
        $this->assertDatabaseCount('research_queues', 0);
        $this->assertSame(100, $planet->fresh()->metal);

        $planet->laboratory_level = 1;
        $planet->save();
        $this->actingAs($planet->user)->from(route('research.index'))
            ->post(route('planet.researches.store', $planet), ['technology' => 'energy'])->assertSessionHasErrors('resources');
        $this->assertDatabaseCount('research_queues', 0);
        $this->assertSame(50, $planet->fresh()->crystal);
    }

    public function test_only_one_research_can_run_and_cancelling_refunds_resources(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 1, 'metal' => 1000, 'crystal' => 2000, 'deuterium' => 1000]);
        $this->actingAs($planet->user)->post(route('planet.researches.store', $planet), ['technology' => 'energy'])->assertRedirect();
        $this->actingAs($planet->user)->from(route('research.index'))
            ->post(route('planet.researches.store', $planet), ['technology' => 'computer'])->assertSessionHasErrors('technology');
        $this->assertDatabaseCount('research_queues', 1);
        $this->actingAs($planet->user)->delete(route('researches.destroy'))->assertRedirect(route('research.index'));
        $this->assertDatabaseCount('research_queues', 0);
        $this->assertSame(1000, $planet->fresh()->metal);
        $this->assertSame(2000, $planet->fresh()->crystal);
        $this->assertSame(1000, $planet->fresh()->deuterium);
    }

    public function test_cancelling_an_already_completed_research_completes_it_without_a_refund(): void
    {
        $this->travelTo(Carbon::parse('2026-11-12 12:00:00', 'UTC'));
        $planet = $this->createPlanet(['laboratory_level' => 1, 'crystal' => 100]);
        ResearchQueue::create(['universe_id' => $planet->universe_id, 'user_id' => $planet->user_id,
            'planet_id' => $planet->id, 'technology_key' => 'energy', 'technology_code' => 113,
            'target_level' => 1, 'cost_metal' => 0, 'cost_crystal' => 800, 'cost_deuterium' => 400,
            'completes_at' => now()->subSecond()]);

        $this->actingAs($planet->user)->delete(route('researches.destroy'))->assertSessionHasErrors('research');
        $this->assertDatabaseHas('users', ['id' => $planet->user_id, 'energy_technology_level' => 1]);
        $this->assertDatabaseCount('research_queues', 0);
        $this->assertSame(100, $planet->fresh()->crystal);
        $this->travelBack();
    }

    public function test_completed_research_updates_the_level_on_the_next_game_request(): void
    {
        $this->travelTo(Carbon::parse('2026-11-12 12:00:00', 'UTC'));
        $planet = $this->createPlanet(['laboratory_level' => 1]);
        ResearchQueue::create(['universe_id' => $planet->universe_id, 'user_id' => $planet->user_id,
            'planet_id' => $planet->id, 'technology_key' => 'energy', 'technology_code' => 113,
            'target_level' => 1, 'cost_metal' => 0, 'cost_crystal' => 800, 'cost_deuterium' => 400,
            'completes_at' => now()->subSecond()]);
        $this->actingAs($planet->user)->get(route('research.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Research/Index')
                ->where('researches.5.level', 1)->where('activeResearch', null));
        $this->assertDatabaseHas('users', ['id' => $planet->user_id, 'energy_technology_level' => 1]);
        $this->assertDatabaseCount('research_queues', 0);
        $this->travelBack();
    }

    public function test_laboratory_can_be_built_and_cannot_be_queued_twice(): void
    {
        $planet = $this->createPlanet(['metal' => 500, 'crystal' => 500, 'deuterium' => 500]);
        $this->actingAs($planet->user)->post(route('planet.buildings.upgrade', $planet), ['building' => 'laboratory'])
            ->assertRedirect(route('buildings.index', ['planet' => $planet->id]));
        $this->assertDatabaseHas('planet_building_queues', ['planet_id' => $planet->id, 'building_key' => 'laboratory',
            'building_code' => 31, 'cost_metal' => 200, 'cost_crystal' => 400, 'cost_deuterium' => 200]);
        $this->actingAs($planet->user)->from(route('buildings.index'))
            ->post(route('planet.buildings.upgrade', $planet), ['building' => 'laboratory'])->assertSessionHasErrors('building');
        $this->assertDatabaseCount('planet_building_queues', 1);
    }

    public function test_research_started_without_a_suspended_bonus_keeps_its_progress_when_reenabled(): void
    {
        $planet = $this->createPlanet(['laboratory_level' => 3, 'metal' => 100000, 'crystal' => 100000, 'deuterium' => 100000]);
        $user = $planet->user;
        $user->forceFill(['spy_technology_level' => 7, 'officer_spy_level' => 1, 'officer_spy_research_bonus' => 5])->save();
        config()->set('modules.officers.disabled', ['610']);
        $service = app(ResearchService::class);
        $queue = $service->start($user, $planet, 'spy');

        $this->assertSame(8, (int) $queue->target_level);
        $this->assertSame(3, $service->effectiveQueueTarget($user, $queue));
        $this->actingAs($user)->get(route('research.index'))->assertInertia(fn (Assert $page) => $page
            ->where('activeResearch.targetLevel', 3)->where('researches.0.level', 2));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('researchQueue.target_level', 3));

        $queue->update(['completes_at' => now()->subSecond()]);
        $service->complete($user);
        $this->assertSame(3, $user->fresh()->spy_technology_level);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'spy_technology_level' => 8, 'officer_spy_research_bonus' => 5]);
        config()->set('modules.officers.disabled', []);
        $this->assertSame(8, $user->fresh()->spy_technology_level);
    }

    private function createPlanet(array $attributes = []): Planet
    {
        $universe = Universe::create(['name' => 'Andromède', 'slug' => fake()->unique()->slug()]);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $planet = new Planet(['name' => 'Nova Prime']);
        $planet->universe()->associate($universe);
        $planet->user()->associate($user);
        $planet->galaxy = 1;
        $planet->system = 1;
        $planet->position = fake()->unique()->numberBetween(1, 15);
        $planet->metal = 500;
        $planet->crystal = 500;
        $planet->deuterium = 500;
        $planet->fields = 163;
        $planet->resources_updated_at = now();
        $planet->forceFill($attributes);
        $planet->save();

        return $planet;
    }
}
