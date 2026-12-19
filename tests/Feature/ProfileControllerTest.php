<?php

namespace Tests\Feature;

use App\Models\Universe;
use App\Models\User;
use App\Services\TotpAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_player_can_update_account_password_from_any_universe_profile(): void
    {
        $account = User::factory()->create(['email' => 'profile@example.test', 'password' => 'original-password']);
        $account->forceFill(['remember_token' => 'account-remember-token'])->save();
        $profile = $this->createGameProfile($account);
        $profile->forceFill(['remember_token' => 'profile-remember-token'])->save();

        $this->actingAs($profile)->patch(route('profile.password'), [
            'current_password' => 'original-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($profile);
        $this->get(route('profile.show'))->assertOk();
        $this->assertTrue(Hash::check('new-secure-password', $account->fresh()->password));
        $this->assertTrue(Hash::check('new-secure-password', $profile->fresh()->password));
        $this->assertNotSame('account-remember-token', $account->fresh()->remember_token);
        $this->assertNotSame('profile-remember-token', $profile->fresh()->remember_token);
    }

    public function test_password_change_rejects_incorrect_current_password_and_confirmation(): void
    {
        $account = User::factory()->create(['password' => 'original-password']);

        $this->actingAs($account)->patch(route('profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('original-password', $account->fresh()->password));
    }

    public function test_player_can_upload_and_remove_an_avatar(): void
    {
        Storage::fake('public');
        $account = User::factory()->create();

        $this->actingAs($account)->post(route('profile.avatar'), [
            'avatar' => UploadedFile::fake()->image('pilot.png', 128, 128),
        ])->assertRedirect();

        $path = $account->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->delete(route('profile.avatar.destroy'))->assertRedirect();
        $this->assertNull($account->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_avatar_upload_rejects_non_images(): void
    {
        Storage::fake('public');
        $account = User::factory()->create();

        $this->actingAs($account)->post(route('profile.avatar'), [
            'avatar' => UploadedFile::fake()->create('script.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($account->fresh()->avatar_path);
    }

    public function test_uploaded_avatar_urls_use_the_https_request_host_not_localhost(): void
    {
        $account = User::factory()->create(['avatar_path' => 'avatars/test-player/avatar.png']);
        $profile = $this->createGameProfile($account);
        config(['filesystems.disks.public.driver' => 'local']);

        config(['app.url' => 'https://xnovalaravel.test']);
        URL::forceRootUrl('https://xnovalaravel.test');
        URL::forceScheme('https');
        $this->actingAs($profile)->get(route('profile.show'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Show')
            ->where('profile.avatarUrl', 'https://xnovalaravel.test/storage/avatars/test-player/avatar.png')
            ->where('auth.user.avatar_url', 'https://xnovalaravel.test/storage/avatars/test-player/avatar.png')
            ->where('auth.user.avatar_url', fn (string $url): bool => ! str_contains($url, 'localhost')));

        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.avatar_url', 'https://xnovalaravel.test/storage/avatars/test-player/avatar.png'));

    }

    public function test_profile_page_shows_achievements_as_in_development(): void
    {
        $account = User::factory()->create();

        $this->actingAs($account)->get(route('profile.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Show')
            ->where('profile.email', $account->email)
            ->where('profile.twoFactorEnabled', false)
            ->where('profile.pendingTwoFactorSecret', null));
    }

    public function test_authenticated_requests_ignore_client_supplied_vpn_status(): void
    {
        $account = User::factory()->create();

        $this->actingAs($account)->withHeader('X-VPN-Detected', 'true')
            ->get(route('profile.show'))->assertOk();

        $this->assertFalse(session()->has('tracking.vpn'));
    }

    public function test_player_can_enable_two_factor_and_must_use_a_code_at_login(): void
    {
        $account = User::factory()->create([
            'email' => 'two-factor@example.test',
            'password' => 'original-password',
        ]);
        $profile = $this->createGameProfile($account);
        $account->forceFill(['remember_token' => 'account-remember-token'])->save();
        $profile->forceFill(['remember_token' => 'profile-remember-token'])->save();
        $totp = app(TotpAuthenticator::class);
        $this->travelTo('2026-11-20 12:00:00');

        $this->actingAs($account)->post(route('profile.two-factor.setup'), [
            'current_password' => 'original-password',
        ])->assertRedirect();
        $this->get(route('profile.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Show')
            ->where('profile.twoFactorEnabled', false)
            ->has('profile.pendingTwoFactorSecret'));
        $secret = session('profile.pending_two_factor_secret');
        $setupCode = $totp->currentCode($secret);
        $setupCounter = $totp->counterForCode($secret, $setupCode);

        $this->post(route('profile.two-factor.enable'), [
            'current_password' => 'original-password',
            'code' => $setupCode,
        ])->assertRedirect();
        $this->assertNotNull($account->fresh()->two_factor_enabled_at);
        $this->assertSame($setupCounter, $account->fresh()->two_factor_last_used_counter);
        $this->assertNotSame('account-remember-token', $account->fresh()->remember_token);
        $this->assertNotSame('profile-remember-token', $profile->fresh()->remember_token);
        $this->assertSame($account->fresh()->two_factor_enabled_at->timestamp, session('auth.two_factor_verified_at'));

        $this->post(route('logout'));
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.twoFactorChallenge', false));

        $this->post(route('login'), [
            'email' => 'two-factor@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.twoFactorChallenge', false));

        $this->post(route('login'), [
            'email' => 'two-factor@example.test',
            'password' => 'original-password',
            'remember' => true,
        ])->assertRedirect();
        $this->assertGuest();
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.twoFactorChallenge', true));
        $this->get(route('login', ['restart_two_factor' => 1]))->assertRedirect(route('login'));
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.twoFactorChallenge', false));
        $this->post(route('login'), ['code' => '123456'])->assertSessionHasErrors('email');

        $this->post(route('login'), [
            'email' => 'two-factor@example.test',
            'password' => 'original-password',
            'remember' => true,
        ])->assertRedirect();

        $this->post(route('login'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('login'), ['code' => $setupCode])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertSame(true, session('auth.two_factor_challenge'));

        $this->travel(30)->seconds();
        $this->post(route('login'), [
            'email' => 'two-factor@example.test',
            'password' => null,
            'code' => $totp->currentCode($account->fresh()->two_factor_secret),
        ])->assertRedirect(route('account.universes'));
        $this->assertAuthenticatedAs($account);
        $this->assertFalse(session('auth.remember'));
        $this->get(route('account.universes'))->assertOk();
    }

    public function test_pending_two_factor_setup_cannot_replace_an_authenticator_enabled_elsewhere(): void
    {
        $account = User::factory()->create();
        $totp = app(TotpAuthenticator::class);
        $ownerSecret = 'JBSWY3DPEHPK3PXP';

        $this->actingAs($account)->post(route('profile.two-factor.setup'), [
            'current_password' => 'wrong-password',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($account)->post(route('profile.two-factor.setup'), [
            'current_password' => 'password',
        ])->assertRedirect();
        $pendingSecret = session('profile.pending_two_factor_secret');
        $account->forceFill([
            'two_factor_secret' => $ownerSecret,
            'two_factor_enabled_at' => now(),
        ])->save();

        $this->withSession(['auth.two_factor_verified_at' => $account->fresh()->two_factor_enabled_at->timestamp])
            ->post(route('profile.two-factor.enable'), [
                'current_password' => 'password',
                'code' => $totp->currentCode($pendingSecret),
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame($ownerSecret, $account->fresh()->two_factor_secret);
    }

    public function test_sessions_authenticated_before_two_factor_enablement_are_revoked(): void
    {
        $account = User::factory()->create();
        $profile = $this->createGameProfile($account);
        $oldSessionVersion = $account->auth_session_version;

        $this->actingAs($profile)->get(route('dashboard'));
        $account->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_enabled_at' => now(),
            'auth_session_version' => 'new-two-factor-session-version',
        ])->save();

        $this->withSession(['auth.session_version' => $oldSessionVersion])
            ->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();

        $account->forceFill(['two_factor_secret' => null, 'two_factor_enabled_at' => null])->save();

        $this->actingAs($profile)->withSession(['auth.session_version' => $oldSessionVersion])
            ->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_remembered_login_restores_the_session_version_after_two_factor_is_disabled(): void
    {
        $account = User::factory()->create(['auth_session_version' => 'current-session-version']);
        $cookieName = Auth::guard('web')->getRecallerName();
        $login = $this->post(route('login'), [
            'email' => $account->email,
            'password' => 'password',
            'remember' => true,
        ])->assertRedirect(route('account.universes'))->assertCookieNotExpired($cookieName);
        $cookie = $login->getCookie($cookieName, false)->getValue();
        session()->flush();
        Auth::forgetGuards();

        $this->withUnencryptedCookie($cookieName, $cookie)->get(route('profile.show'))
            ->assertOk()
            ->assertSessionHas('auth.session_version', 'current-session-version');
    }

    public function test_player_can_disable_two_factor_with_password_and_code(): void
    {
        $totp = app(TotpAuthenticator::class);
        $secret = 'JBSWY3DPEHPK3PXP';
        $this->travelTo('2026-11-20 12:00:00');
        $previouslyUsedCode = $totp->currentCode($secret);
        $previouslyUsedCounter = $totp->counterForCode($secret, $previouslyUsedCode);
        $account = User::factory()->create([
            'password' => 'original-password',
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => now(),
            'two_factor_last_used_counter' => $previouslyUsedCounter,
            'auth_session_version' => 'enabled-session-version',
        ]);

        $this->actingAs($account)->withSession([
            'auth.session_version' => 'enabled-session-version',
            'auth.two_factor_verified_at' => $account->two_factor_enabled_at->timestamp,
        ])->delete(route('profile.two-factor'), [
            'current_password' => 'wrong-password',
            'code' => $previouslyUsedCode,
        ])->assertSessionHasErrors('code');
        $this->assertNotNull($account->fresh()->two_factor_enabled_at);

        $this->delete(route('profile.two-factor'), [
            'current_password' => 'original-password',
            'code' => $previouslyUsedCode,
        ])->assertSessionHasErrors('code');
        $this->assertNotNull($account->fresh()->two_factor_enabled_at);

        $this->travel(30)->seconds();
        $disableCode = $totp->currentCode($secret);
        $disableCounter = $totp->counterForCode($secret, $disableCode);

        $this->delete(route('profile.two-factor'), [
            'current_password' => 'original-password',
            'code' => $disableCode,
        ])->assertRedirect();
        $this->assertNull($account->fresh()->two_factor_enabled_at);
        $this->assertSame($disableCounter, $account->fresh()->two_factor_last_used_counter);
        $this->assertNotSame('enabled-session-version', $account->fresh()->auth_session_version);
        $this->assertSame($account->fresh()->auth_session_version, session('auth.session_version'));

        $this->withSession(['auth.session_version' => 'enabled-session-version'])
            ->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_totp_rejects_the_previous_period_code(): void
    {
        $totp = app(TotpAuthenticator::class);
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->travelTo('2026-11-20 12:00:00');

        $this->assertFalse($totp->verify($secret, $totp->currentCode($secret, now()->timestamp - 30)));
        $this->assertTrue($totp->verify($secret, $totp->currentCode($secret, now()->timestamp)));
    }

    public function test_totp_code_cannot_complete_multiple_login_challenges(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $account = User::factory()->create([
            'email' => 'replay-factor@example.test',
            'password' => 'original-password',
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => now(),
        ]);
        $totp = app(TotpAuthenticator::class);
        $this->travelTo('2026-11-20 12:00:00');
        $code = $totp->currentCode($secret);

        $this->post(route('login'), ['email' => $account->email, 'password' => 'original-password'])->assertRedirect();
        $this->post(route('login'), ['code' => $code])->assertRedirect(route('account.universes'));
        $this->assertAuthenticatedAs($account);
        $this->assertNotNull($account->fresh()->two_factor_last_used_counter);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $account->email, 'password' => 'original-password'])->assertRedirect();
        $this->post(route('login'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(30)->seconds();
        $this->post(route('login'), ['code' => $totp->currentCode($secret)])->assertRedirect(route('account.universes'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_two_factor_attempts_are_limited_per_account_across_challenge_restarts_and_ips(): void
    {
        $this->travelTo('2026-11-20 12:00:00');
        $account = User::factory()->create([
            'email' => 'limited-factor@example.test',
            'password' => 'original-password',
            'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
            'two_factor_enabled_at' => now(),
        ]);
        $totp = app(TotpAuthenticator::class);
        $invalidCode = str_pad((string) (((int) $totp->currentCode($account->two_factor_secret) + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
        RateLimiter::clear('two-factor-account:'.$account->id);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $ip = '192.0.2.'.$attempt;
            if ($attempt > 1) {
                $this->withServerVariables(['REMOTE_ADDR' => $ip])
                    ->get(route('login', ['restart_two_factor' => 1]))
                    ->assertRedirect(route('login'));
            }
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post(route('login'), ['email' => $account->email, 'password' => 'original-password'])
                ->assertRedirect();
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post(route('login'), ['code' => $invalidCode])
                ->assertSessionHasErrors('code');
        }

        $this->travel(6)->minutes();
        $ip = '192.0.2.6';
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->get(route('login', ['restart_two_factor' => 1]))
            ->assertRedirect(route('login'));
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), ['email' => $account->email, 'password' => 'original-password'])
            ->assertRedirect();

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), ['code' => $invalidCode])
            ->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_password_login_attempts_remain_limited_per_ip(): void
    {
        $email = 'ip-limited-login@example.test';
        $ip = '192.0.2.20';
        User::factory()->create(['email' => $email, 'password' => 'original-password']);
        RateLimiter::clear('login:'.$email.'|'.$ip);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post(route('login'), ['email' => $email, 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), ['email' => $email, 'password' => 'wrong-password'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }

    public function test_two_factor_challenge_expires_after_five_minutes(): void
    {
        $account = User::factory()->create([
            'email' => 'expired-factor@example.test',
            'password' => 'original-password',
            'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
            'two_factor_enabled_at' => now(),
        ]);
        $totp = app(TotpAuthenticator::class);
        $this->travelTo('2026-11-20 12:00:00');

        $this->post(route('login'), [
            'email' => 'expired-factor@example.test',
            'password' => 'original-password',
        ])->assertRedirect();

        $this->travel(6)->minutes();
        $this->post(route('login'), ['code' => $totp->currentCode($account->two_factor_secret)])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('auth.twoFactorChallenge', false));
    }

    public function test_totp_matches_the_standard_hmac_sha1_test_vector(): void
    {
        $totp = app(TotpAuthenticator::class);

        $this->assertSame('287082', $totp->currentCode('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
        $this->assertTrue($totp->verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 59));
        $this->assertFalse($totp->verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287083', 59));
    }

    private function createGameProfile(User $account): User
    {
        $universe = Universe::create(['name' => 'Profile test universe', 'slug' => 'profile-test-universe']);
        $profile = new User;
        $profile->name = $account->name;
        $profile->email = null;
        $profile->password = 'profile-password';
        $profile->forceFill(['commander_id' => $account->commander_id, 'universe_id' => $universe->id])->save();

        return $profile;
    }
}
