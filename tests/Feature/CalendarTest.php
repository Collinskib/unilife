<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\StudyGroup;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_calendar_url_contains_google_calendar_template(): void
    {
        $user = User::factory()->create();
        $event = Event::create([
            'user_id' => $user->id,
            'title' => 'Tech Meetup',
            'description' => 'Networking event',
            'venue' => 'Main Hall',
            'location' => 'Nairobi',
            'starts_at' => '2026-12-10 14:00:00',
            'ends_at' => '2026-12-10 16:00:00',
            'status' => 'active',
        ]);

        $url = $event->calendarUrl();
        $this->assertStringContainsString('https://calendar.google.com/calendar/render', $url);
        $this->assertStringContainsString('action=TEMPLATE', $url);
        $this->assertStringContainsString('text=Tech+Meetup', $url);
        $this->assertStringContainsString('dates=', $url);
        $this->assertStringContainsString('location=', $url);
    }

    public function test_event_show_page_has_add_to_calendar_button(): void
    {
        $user = User::factory()->create();
        $event = Event::create([
            'user_id' => $user->id,
            'title' => 'Study Jam',
            'venue' => 'Library',
            'starts_at' => now()->addDay(),
            'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Add to Google Calendar');
    }

    public function test_api_event_json_includes_calendar_url(): void
    {
        $user = User::factory()->create();
        $event = Event::create([
            'user_id' => $user->id,
            'title' => 'API Event',
            'venue' => 'Hall',
            'starts_at' => now()->addDay(),
            'status' => 'active',
        ]);

        Sanctum::actingAs($user);
        $this->getJson("/api/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('calendar_url', fn ($url) => str_contains($url, 'calendar.google.com'));
    }

    public function test_study_group_calendar_url_requires_meeting_time(): void
    {
        $user = User::factory()->create();
        $university = University::create(['name' => 'Test Uni']);

        $group = StudyGroup::create([
            'name' => 'CS Group',
            'created_by' => $user->id,
            'university_id' => $university->id,
            'is_public' => true,
        ]);

        $this->assertNull($group->calendarUrl());

        $group->update(['next_meeting_at' => '2026-12-12 18:00:00']);
        $url = $group->calendarUrl();
        $this->assertNotNull($url);
        $this->assertStringContainsString('Study+Group%3A+CS+Group', $url);
        $this->assertStringContainsString('dates=', $url);
    }

    public function test_api_group_create_and_update_meeting_time(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/study-groups', [
            'name' => 'API Group',
            'next_meeting_at' => '2026-12-15 19:00:00',
        ]);
        $create->assertCreated();
        $this->assertNotNull($create->json('calendar_url'));

        $groupId = $create->json('id');
        $this->patchJson("/api/study-groups/{$groupId}", [
            'next_meeting_at' => '2026-12-16 20:00:00',
        ])->assertOk();

        $this->getJson('/api/study')->assertOk()
            ->assertJsonPath('groups.0.next_meeting_at', '2026-12-16T20:00:00+00:00');
    }
}
