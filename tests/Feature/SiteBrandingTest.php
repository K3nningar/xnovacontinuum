<?php

namespace Tests\Feature;

use App\Models\Universe;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteBrandingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_founder_can_change_the_default_game_title(): void
    {
        $founder = User::factory()->create();
        $founder->forceFill(['admin_level' => 4])->save();
        $this->actingAs($founder)->get(route('admin.index'))
            ->assertInertia(fn (Assert $page) => $page->where('siteTitle', 'XNOVA')->where('siteSubtitle', ''));

        $title = 'Nebula Galactic Command Center';
        $this->patch(route('admin.branding.update'), ['title' => $title, 'subtitle' => 'Stellar frontier'])
            ->assertRedirect(route('admin.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('site_settings', ['key' => 'brand_title', 'value' => $title]);
        $this->assertDatabaseHas('site_settings', ['key' => 'brand_subtitle', 'value' => 'Stellar frontier']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'site_branding_updated']);
        $this->get(route('admin.index'))->assertInertia(fn (Assert $page) => $page
            ->where('siteTitle', $title)->where('siteSubtitle', 'Stellar frontier'));
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('siteTitle', $title)
            ->where('seo.title', str_replace('XNova Continuum', $title, __('meta.home.title'))));
    }

    public function test_title_updates_require_founder_access_and_a_valid_title(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['admin_level' => 3])->save();
        $this->actingAs($admin)->patch(route('admin.branding.update'), ['title' => 'Other'])->assertForbidden();

        $founder = User::factory()->create();
        $founder->forceFill(['admin_level' => 4])->save();
        $this->actingAs($founder)->from(route('admin.index'))->patch(route('admin.branding.update'), ['title' => '   '])
            ->assertSessionHasErrors('title');
        $this->patch(route('admin.branding.update'), ['title' => str_repeat('a', 61), 'subtitle' => str_repeat('b', 101)])
            ->assertSessionHasErrors(['title', 'subtitle']);
        $this->assertDatabaseMissing('site_settings', ['key' => 'brand_title']);
    }

    public function test_game_header_receives_the_current_universe_name(): void
    {
        $universe = Universe::create(['name' => 'Andromeda', 'slug' => 'andromeda', 'status' => 'active']);
        $player = User::factory()->create(['universe_id' => $universe->id]);

        $this->actingAs($player)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('currentUniverseName', 'Andromeda'));
    }
}
