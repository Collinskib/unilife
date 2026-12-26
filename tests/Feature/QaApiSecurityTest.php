<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Event;
use App\Models\EventJoinRequest;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QaApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_api_endpoints_reject_guests(): void
    {
        foreach (['/api/me', '/api/events', '/api/listings', '/api/conversations', '/api/notifications'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
    }

    public function test_api_registration_requires_confirmed_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'QA Student',
            'email' => 'qa-student@example.test',
            'password' => 'correct horse battery',
            'password_confirmation' => 'different password',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'qa-student@example.test']);
    }

    public function test_api_token_can_login_read_profile_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'token-user@example.test',
            'password' => Hash::make('secret-password'),
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'token-user@example.test',
            'password' => 'secret-password',
        ])->assertOk();

        $token = $login->json('token');
        $this->assertIsString($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')->assertOk()->assertJsonPath('email', $user->email);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_duplicate_invite_only_join_request_is_idempotent(): void
    {
        Notification::fake();
        $university = University::create(['name' => 'QA University']);
        $organizer = User::factory()->create(['university_id' => $university->id]);
        $student = User::factory()->create(['university_id' => $university->id]);
        $event = Event::create([
            'user_id' => $organizer->id,
            'university_id' => $university->id,
            'title' => 'Invite-only QA social',
            'category' => 'Clubs & Societies',
            'starts_at' => now()->addDays(2),
            'venue' => 'QA Hall',
            'visibility' => 'invite',
            'status' => 'active',
        ]);

        Sanctum::actingAs($student);
        $this->postJson("/api/events/{$event->id}/join-request")->assertCreated();
        $this->postJson("/api/events/{$event->id}/join-request")->assertCreated();

        $this->assertSame(1, EventJoinRequest::where('event_id', $event->id)->where('user_id', $student->id)->count());
    }

    public function test_user_cannot_read_or_post_to_another_users_conversation(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $stranger = User::factory()->create();
        $conversation = Conversation::create(['is_group' => false, 'created_by' => $first->id]);
        $conversation->participants()->attach([$first->id, $second->id]);

        Sanctum::actingAs($stranger);
        $this->getJson("/api/chat/{$conversation->id}")->assertForbidden();
        $this->postJson("/api/chat/{$conversation->id}", ['body' => 'should not persist'])->assertForbidden();
        $this->assertDatabaseMissing('messages', ['conversation_id' => $conversation->id, 'body' => 'should not persist']);

        Sanctum::actingAs($first);
        $this->postJson("/api/chat/{$conversation->id}", ['body' => 'participant message'])->assertOk();
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'participant message']);
    }
}
