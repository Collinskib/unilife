<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventChatReactionsTest extends TestCase
{
    use RefreshDatabase;

    private function chat(): array
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();
        $event = Event::create([
            'user_id' => $host->id,
            'title' => 'Test bash',
            'starts_at' => now()->addDay(),
            'venue' => 'Campus hall',
            'status' => 'upcoming',
        ]);
        $event->attendees()->attach($guest->id, ['type' => 'going']);
        $message = $event->chatMessages()->create(['user_id' => $host->id, 'body' => 'hey']);

        return [$host, $guest, $event, $message];
    }

    public function test_react_adds_toggles_and_replaces_reaction(): void
    {
        [$host, $guest, $event, $message] = $this->chat();
        Sanctum::actingAs($guest);

        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '❤️'])
            ->assertOk()->assertJsonPath('reactions.0.emoji', '❤️')->assertJsonPath('reactions.0.count', 1);
        $this->assertSame([$guest->id], $message->fresh()->reactions['❤️']);

        // same emoji again removes it
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '❤️'])
            ->assertOk();
        $this->assertNull($message->fresh()->reactions);

        // a new emoji replaces the old one (one per user)
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '👍']);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '😂']);
        $rx = $message->fresh()->reactions;
        $this->assertArrayNotHasKey('👍', $rx);
        $this->assertSame([$guest->id], $rx['😂']);
    }

    public function test_multiple_members_react_independently(): void
    {
        [$host, $guest, $event, $message] = $this->chat();

        Sanctum::actingAs($guest);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '🔥']);
        Sanctum::actingAs($host);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '🔥'])
            ->assertOk()->assertJsonPath('reactions.0.count', 2);

        $this->assertSame(2, count($message->fresh()->reactions['🔥']));
    }

    public function test_reactions_validate_input_and_permissions(): void
    {
        [$host, $guest, $event, $message] = $this->chat();
        Sanctum::actingAs($guest);

        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => ''])
            ->assertStatus(422);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => 999999, 'emoji' => '❤️'])
            ->assertStatus(403);

        $outsider = User::factory()->create();
        Sanctum::actingAs($outsider);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'react', 'mid' => $message->id, 'emoji' => '❤️'])
            ->assertStatus(403);
    }

    public function test_poll_updates_include_reaction_map(): void
    {
        [$host, $guest, $event, $message] = $this->chat();
        $message->toggleReaction($guest, '👍');

        Sanctum::actingAs($host);
        $this->getJson("/api/events/{$event->id}/chat")
            ->assertOk()
            ->assertJsonPath("updates.{$message->id}.reactions.👍.0", $guest->id);
    }

    public function test_delete_for_everyone_clears_reactions(): void
    {
        [$host, $guest, $event, $message] = $this->chat();
        $message->toggleReaction($guest, '👍');

        Sanctum::actingAs($host);
        $this->postJson("/api/events/{$event->id}/chat", ['do' => 'delete', 'for' => 'everyone', 'ids' => (string) $message->id])
            ->assertOk();
        $this->assertNull($message->fresh()->reactions);
    }
}
