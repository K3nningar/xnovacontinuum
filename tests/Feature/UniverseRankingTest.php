<?php

namespace Tests\Feature;

use App\Models\Fleet;
use App\Models\Planet;
use App\Models\Universe;
use App\Models\User;
use App\Services\UniverseRanking;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UniverseRankingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_ranking_averages_completed_progress_and_scopes_it_to_the_active_universe(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test', 'status' => 'active']);
        $otherUniverse = Universe::create(['name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        $player = User::factory()->create(['universe_id' => $universe->id]);
        $rival = User::factory()->create(['universe_id' => $universe->id]);
        $outsider = User::factory()->create(['universe_id' => $otherUniverse->id]);
        $player->forceFill(['energy_technology_level' => 5, 'officer_geologist_level' => 2])->save();
        $planet = $this->planet($player, 1, ['metal_mine_level' => 10, 'unit_202' => 4, 'unit_401' => 3]);
        $this->planet($rival, 2, ['unit_202' => 30]);
        $this->planet($outsider, 3, ['unit_202' => 1000]);
        Fleet::create([
            'universe_id' => $universe->id, 'user_id' => $player->id, 'origin_planet_id' => $planet->id,
            'mission' => 'transport', 'ships' => [202 => 2], 'status' => 'outbound', 'arrives_at' => now()->addHour(),
        ]);
        DB::table('moon_stocks')->insert([
            'planet_id' => $planet->id, 'orbit' => 1, 'moon_base_level' => 2,
            'unit_stock' => json_encode([202 => 1], JSON_THROW_ON_ERROR),
        ]);

        $this->actingAs($player)->get(route('ranking.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')->where('universe.id', $universe->id)
            ->has('entries.data', 2)->where('entries.data.0.id', $rival->id)
            ->where('entries.data.1.id', $player->id)->where('current.rank', 2)
            ->where('current.average', 5.8)->where('current.profile', 'defensive')
            ->where('current.points', ['buildings' => 12, 'research' => 5, 'fleet' => 7, 'defences' => 3, 'officers' => 2])
            ->missing('entries.data.0.points'));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('ranking.rank', 2)->where('ranking.average', 5.8)->where('ranking.profile', 'defensive'));
    }

    public function test_equal_scores_share_a_rank_and_fleet_orientation_handles_ties(): void
    {
        $universe = Universe::create(['name' => 'Test', 'slug' => 'test', 'status' => 'active']);
        $first = User::factory()->create(['universe_id' => $universe->id]);
        $second = User::factory()->create(['universe_id' => $universe->id]);
        $third = User::factory()->create(['universe_id' => $universe->id]);
        $this->planet($first, 1, ['unit_202' => 5]);
        $this->planet($second, 2, ['unit_202' => 5]);
        $this->planet($third, 3, ['metal_mine_level' => 2, 'unit_202' => 2]);
        $standings = app(UniverseRanking::class)->standings($universe->id);

        $this->assertSame([1, 1, 3], $standings->pluck('rank')->all());
        $this->assertSame(['aggressive', 'aggressive', 'balanced'], $standings->pluck('profile')->all());
    }

    public function test_ranking_requires_a_signed_in_player_in_an_active_universe(): void
    {
        $this->get(route('ranking.index'))->assertRedirect(route('login'));
        $account = User::factory()->create();
        $this->actingAs($account)->get(route('ranking.index'))->assertRedirect(route('dashboard'));
    }

    private function planet(User $user, int $position, array $levels): Planet
    {
        $planet = new Planet(['name' => 'Planet '.$position]);
        $planet->forceFill([
            'universe_id' => $user->universe_id, 'user_id' => $user->id,
            'galaxy' => 1, 'system' => 1, 'position' => $position, 'resources_updated_at' => now(),
            ...$levels,
        ])->save();

        return $planet;
    }
}
