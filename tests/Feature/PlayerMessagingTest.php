<?php

declare(strict_types=1);

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.5.0-alpha
 * Revision : ca395f1
 * Description : Tests private player messaging.
 */

namespace Tests\Feature;

use App\Models\Universe;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PlayerMessagingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_private_messages_are_delivered_and_only_the_recipient_can_mark_them_read(): void
    {
        $universe = Universe::query()->create(['name' => 'Test', 'slug' => 'test']);
        $sender = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Sender']);
        $recipient = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Recipient']);
        $third = User::factory()->create(['universe_id' => $universe->id]);
        $body = '<script>alert(1)</script>';

        $this->actingAs($sender)->post(route('messages.store'), ['recipient' => 'Recipient', 'body' => $body, 'sender_id' => $third->id])
            ->assertRedirect(route('messages.index', ['player' => $recipient->id]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('player_messages', ['sender_id' => $sender->id, 'recipient_id' => $recipient->id, 'body' => $body, 'read_at' => null]);
        $this->actingAs($recipient)->getJson(route('messages.unread'))->assertOk()->assertJsonPath('count', 1);
        $this->get(route('messages.index', ['player' => $sender->id]))->assertOk()->assertDontSee($body, false)
            ->assertInertia(fn (Assert $page) => $page->component('Messages/Index')->has('messages.data', 1)
                ->where('messages.data.0.body', $body)->where('conversations.0.unread_count', 1));
        $this->assertDatabaseHas('player_messages', ['recipient_id' => $recipient->id, 'read_at' => null]);

        $this->actingAs($third)->post(route('messages.read', $sender->id))->assertRedirect();
        $this->assertDatabaseHas('player_messages', ['recipient_id' => $recipient->id, 'read_at' => null]);
        $this->actingAs($recipient)->post(route('messages.read', $sender->id))->assertRedirect();
        $this->getJson(route('messages.unread'))->assertJsonPath('count', 0);
        $this->assertNotNull(DB::table('player_messages')->value('read_at'));

        $this->actingAs($third)->get(route('messages.index', ['player' => $sender->id]))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 0)->has('conversations', 0));
    }

    public function test_recipient_and_message_validation_prevent_cross_universe_or_invalid_sends(): void
    {
        $universe = Universe::query()->create(['name' => 'One', 'slug' => 'one']);
        $otherUniverse = Universe::query()->create(['name' => 'Two', 'slug' => 'two']);
        $sender = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Sender']);
        $recipient = User::factory()->create(['universe_id' => $universe->id, 'name' => 'Recipient']);
        $outsider = User::factory()->create(['universe_id' => $otherUniverse->id, 'name' => 'Outsider']);

        $this->actingAs($sender);
        foreach (['Sender', 'Outsider', 'Missing'] as $name) {
            $this->post(route('messages.store'), ['recipient' => $name, 'body' => 'Hello'])->assertSessionHasErrors('recipient');
        }
        $this->post(route('messages.store'), ['recipient_id' => $outsider->id, 'body' => 'Hello'])->assertSessionHasErrors('recipient');
        $this->post(route('messages.store'), ['recipient_id' => $recipient->id, 'body' => str_repeat('x', 2001)])->assertSessionHasErrors('body');
        $this->post(route('messages.store'), ['recipient_id' => $recipient->id, 'body' => ''])->assertSessionHasErrors('body');
        $this->get(route('messages.index', ['player' => $outsider->id]))->assertNotFound();
        $this->post(route('messages.read', $outsider->id))->assertNotFound();
        $this->assertDatabaseCount('player_messages', 0);
    }

    public function test_authentication_and_an_active_universe_profile_are_required(): void
    {
        $this->get(route('messages.index'))->assertRedirect(route('login'));
        $this->post(route('messages.store'))->assertRedirect(route('login'));
        $account = User::factory()->create(['universe_id' => null]);
        $this->actingAs($account)->get(route('messages.index'))->assertForbidden();
        $this->post(route('messages.store'), [])->assertForbidden();
        $this->getJson(route('messages.unread'))->assertJsonPath('count', 0);
    }

    #[TestWith(['GET', 'messages.index'])]
    #[TestWith(['GET', 'messages.unread'])]
    #[TestWith(['POST', 'messages.store'])]
    #[TestWith(['POST', 'messages.read'])]
    public function test_messaging_requires_verified_two_factor_session(string $method, string $routeName): void
    {
        $universe = Universe::query()->create(['name' => 'Test', 'slug' => 'test']);
        $account = User::factory()->create(['two_factor_enabled_at' => now()]);
        $player = User::factory()->create(['universe_id' => $universe->id, 'commander_id' => $account->commander_id]);

        $this->actingAs($player)->call($method, route($routeName, $routeName === 'messages.read' ? ['player' => 1] : []))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_conversation_history_is_paginated_and_replies_can_target_a_player_id(): void
    {
        $universe = Universe::query()->create(['name' => 'Test', 'slug' => 'test']);
        $sender = User::factory()->create(['universe_id' => $universe->id]);
        $recipient = User::factory()->create(['universe_id' => $universe->id]);
        foreach (range(1, 51) as $number) {
            DB::table('player_messages')->insert(['universe_id' => $universe->id, 'sender_id' => $sender->id,
                'recipient_id' => $recipient->id, 'body' => "Message {$number}", 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->actingAs($recipient)->get(route('messages.index', ['player' => $sender->id]))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 50)->where('messages.data.0.body', 'Message 51'));
        $this->get(route('messages.index', ['player' => $sender->id, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.body', 'Message 1'));
        $this->post(route('messages.store'), ['recipient_id' => $sender->id, 'body' => 'Reply'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('player_messages', ['sender_id' => $recipient->id, 'recipient_id' => $sender->id, 'body' => 'Reply']);
    }
}
