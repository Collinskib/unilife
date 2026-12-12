<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatReactionsTest extends TestCase
{
    use RefreshDatabase;

    private function chat(): array
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->participants()->attach([$sender->id, $recipient->id]);
        $message = $conversation->messages()->create(['user_id' => $sender->id, 'body' => 'hey']);

        return [$sender, $recipient, $conversation, $message];
    }

    public function test_react_adds_toggles_and_replaces_reaction(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();
        Sanctum::actingAs($recipient);

        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '❤️'])
            ->assertOk()->assertJsonPath('reactions.0.emoji', '❤️')->assertJsonPath('reactions.0.count', 1);
        $this->assertSame([$recipient->id], $message->fresh()->reactions['❤️']);

        // same emoji again removes it
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '❤️'])
            ->assertOk();
        $this->assertNull($message->fresh()->reactions);

        // reacting with a new emoji replaces the old one (one per user)
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '👍']);
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '😂']);
        $rx = $message->fresh()->reactions;
        $this->assertArrayNotHasKey('👍', $rx);
        $this->assertSame([$recipient->id], $rx['😂']);
    }

    public function test_reactions_validate_input_and_permissions(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();
        Sanctum::actingAs($recipient);

        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => ''])
            ->assertStatus(422);
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => 999999, 'emoji' => '❤️'])
            ->assertStatus(403);

        $outsider = User::factory()->create();
        Sanctum::actingAs($outsider);
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '❤️'])
            ->assertStatus(403);

        // deleted messages can't be reacted to
        Sanctum::actingAs($recipient);
        $message->update(['deleted_at' => now()]);
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'react', 'id' => $message->id, 'emoji' => '❤️'])
            ->assertStatus(403);
    }

    public function test_poll_updates_include_reaction_map(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();
        $message->toggleReaction($recipient, '❤️');

        Sanctum::actingAs($sender);
        $res = $this->getJson("/api/chat/{$conversation->id}?after=0")->assertOk();
        $updates = $res->json('updates');
        $this->assertSame([$recipient->id], array_map('intval', $updates[$message->id]['reactions']['❤️']));
    }

    public function test_delete_for_everyone_clears_reactions(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();
        $message->toggleReaction($recipient, '❤️');

        Sanctum::actingAs($sender);
        $this->postJson("/api/chat/{$conversation->id}", ['do' => 'delete', 'for' => 'everyone', 'ids' => (string) $message->id])
            ->assertOk();
        $this->assertNull($message->fresh()->reactions);
    }

    public function test_message_info_is_sender_only_and_reports_times(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();

        Sanctum::actingAs($sender);
        $this->getJson("/api/chat/{$conversation->id}/info/{$message->id}")
            ->assertOk()
            ->assertJsonPath('id', $message->id)
            ->assertJsonStructure(['sent_at', 'delivered_at', 'read_at', 'readers']);

        // recipient cannot see info for the sender's message
        Sanctum::actingAs($recipient);
        $this->getJson("/api/chat/{$conversation->id}/info/{$message->id}")->assertStatus(403);

        // outsider is rejected outright
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/chat/{$conversation->id}/info/{$message->id}")->assertStatus(403);
    }

    public function test_message_info_marks_reader_after_they_poll(): void
    {
        [$sender, $recipient, $conversation, $message] = $this->chat();

        // recipient polls — that marks the message delivered + read
        Sanctum::actingAs($recipient);
        $this->getJson("/api/chat/{$conversation->id}?after=0")->assertOk();

        Sanctum::actingAs($sender);
        $res = $this->getJson("/api/chat/{$conversation->id}/info/{$message->id}")->assertOk();
        $this->assertNotNull($res->json('read_at'));
        $this->assertNotNull($res->json('delivered_at'));
        $this->assertTrue($res->json('readers.0.read'));
    }
}
