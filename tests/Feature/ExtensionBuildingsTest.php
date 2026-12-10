<?php

namespace Tests\Feature;

use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use App\Services\ArtifactExcavation;
use App\Services\GameModules;
use App\Services\PlanetEconomy;
use App\Services\ResearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ExtensionBuildingsTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['excavator', 50000, 25000, 10000])]
    #[TestWith(['particle_accelerator', 100000, 200000, 50000])]
    public function test_extension_building_can_be_built_once(string $key, int $metal, int $crystal, int $deuterium): void
    {
        [$user, $planet] = $this->player();
        $this->actingAs($user)->post(route('planet.buildings.upgrade', $planet), ['building' => $key])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('planet_building_queues', ['planet_id' => $planet->id, 'building_key' => $key, 'building_code' => null, 'target_level' => 1]);
        $this->assertSame(1_000_000 - $metal, (int) $planet->fresh()->metal);
        $this->assertSame(1_000_000 - $crystal, (int) $planet->fresh()->crystal);
        $this->assertSame(1_000_000 - $deuterium, (int) $planet->fresh()->deuterium);
        $this->post(route('planet.buildings.upgrade', $planet), ['building' => $key])->assertSessionHasErrors('building');
        $planet->buildingQueue()->update(['completes_at' => now()->subSecond()]);
        app(PlanetEconomy::class)->materialize($planet);
        $this->assertSame(1, (int) $planet->fresh()->{$key.'_level'});
        $this->post(route('planet.buildings.upgrade', $planet), ['building' => $key])->assertSessionHasErrors('building');
    }

    public function test_disabled_extension_blocks_buildings_without_charging_resources(): void
    {
        [$user, $planet] = $this->player();
        DB::table('universe_module_settings')->insert(['universe_id' => $user->universe_id, 'key' => 'extension.world_of_wonders', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        foreach (['excavator', 'particle_accelerator'] as $key) {
            $this->actingAs($user)->post(route('planet.buildings.upgrade', $planet), ['building' => $key])->assertSessionHasErrors('building');
        }
        $this->assertSame(1_000_000, (int) $planet->fresh()->metal);
        $this->assertDatabaseCount('planet_building_queues', 0);
    }

    public function test_excavator_must_be_completed_before_drawing(): void
    {
        [$user, $planet] = $this->player();
        $this->app->instance(ArtifactExcavation::class, new class extends ArtifactExcavation
        {
            protected function random(int $minimum, int $maximum): int
            {
                return $maximum;
            }
        });
        $this->actingAs($user)->post(route('artifacts.draw'))->assertSessionHasErrors('draw');
        $this->assertDatabaseCount('artifact_draws', 0);
        $this->post(route('planet.buildings.upgrade', $planet), ['building' => 'excavator']);
        $this->post(route('artifacts.draw'))->assertSessionHasErrors('draw');
        $planet->buildingQueue()->update(['completes_at' => now()->subSecond()]);
        $this->post(route('artifacts.draw'))->assertSessionHas('artifactResult', 'nothing');
        $this->assertSame(1, (int) $planet->fresh()->excavator_level);
    }

    public function test_artifact_menu_requires_an_enabled_extension_and_a_completed_excavator(): void
    {
        [$user, $planet] = $this->player();
        $this->actingAs($user)->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page->where('artifactMenuAvailable', false));

        $this->post(route('planet.buildings.upgrade', $planet), ['building' => 'excavator'])->assertSessionHasNoErrors();
        $this->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page->where('artifactMenuAvailable', false));

        $initialPage = $this->get(route('buildings.index'))->viewData('page');
        $planet->buildingQueue()->update(['completes_at' => now()->subSecond()]);
        $this->get(route('buildings.index'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $initialPage['version'] ?? '',
            'X-Inertia-Partial-Component' => 'Buildings/Index',
            'X-Inertia-Partial-Data' => 'artifactMenuAvailable',
        ])->assertOk()->assertJsonPath('props.artifactMenuAvailable', true);

        $planet->forceFill(['destroyed_at' => now()])->save();
        $this->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page->where('artifactMenuAvailable', false));
        $planet->forceFill(['destroyed_at' => null])->save();

        DB::table('universe_module_settings')->insert(['universe_id' => $user->universe_id, 'key' => 'extension.world_of_wonders', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        $this->get(route('artifacts.index'))->assertInertia(fn (Assert $page) => $page->where('artifactMenuAvailable', false));
    }

    public function test_accelerator_halves_only_new_advanced_research_on_its_planet(): void
    {
        $this->travelTo(now()->startOfSecond());
        [$user, $planet] = $this->player();
        $planet->forceFill(['laboratory_level' => 10])->save();
        $user->forceFill(['energy_technology_level' => 5, 'defence_technology_level' => 5])->save();
        $research = app(ResearchService::class);
        $without = collect($research->catalog($user, $planet->fresh())['researches'])->keyBy('key');
        $planet->forceFill(['particle_accelerator_level' => 1])->save();
        $with = collect($research->catalog($user, $planet->fresh())['researches'])->keyBy('key');
        $this->assertSame((int) floor($without['hyperspace']['duration'] / 2), $with['hyperspace']['duration']);
        $this->assertSame($without['computer']['duration'], $with['computer']['duration']);
        $this->actingAs($user)->post(route('planet.researches.store', $planet), ['technology' => 'hyperspace'])->assertSessionHasNoErrors();
        $queued = $user->researchQueues()->firstOrFail();
        $this->assertSame($with['hyperspace']['duration'], (int) now()->diffInSeconds($queued->completes_at));
        $planet->forceFill(['particle_accelerator_level' => 0])->save();
        $this->assertSame($queued->completes_at->toDateTimeString(), $queued->fresh()->completes_at->toDateTimeString());
        DB::table('universe_module_settings')->insert(['universe_id' => $user->universe_id, 'key' => 'extension.world_of_wonders', 'enabled' => false]);
        app(GameModules::class)->forgetOverrides();
        $planet->forceFill(['particle_accelerator_level' => 1])->save();
        $disabled = collect($research->catalog($user, $planet->fresh())['researches'])->keyBy('key');
        $this->assertSame($without['hyperspace']['duration'], $disabled['hyperspace']['duration']);
    }

    private function player(): array
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => fake()->unique()->slug()]);
        $user = User::factory()->create(['universe_id' => $universe->id]);
        $planet = new Planet(['name' => 'Test planet']);
        $planet->forceFill(['user_id' => $user->id, 'universe_id' => $universe->id, 'galaxy' => 1, 'system' => 1, 'position' => 8, 'fields' => 163, 'metal' => 1_000_000, 'crystal' => 1_000_000, 'deuterium' => 1_000_000, 'resources_updated_at' => now()])->save();

        return [$user, $planet];
    }
}
