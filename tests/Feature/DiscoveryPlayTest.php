<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\University;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiscoveryPlayTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $user, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Test Event',
            'venue' => 'Somewhere',
            'starts_at' => now()->addDays(3),
            'status' => 'active',
        ], $overrides));
    }

    public function test_venues_index_lists_seeded_venues(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/venues')
            ->assertOk()
            ->assertSee('Where should I go?')
            ->assertSee('Featured venues')
            ->assertSee('Carnivore Grounds');
    }

    public function test_venue_show_lists_linked_upcoming_events(): void
    {
        $user = User::factory()->create();
        $venue = Venue::where('name', 'Two Rivers Mall')->firstOrFail();
        $this->event($user, ['title' => 'Mall gig', 'venue_id' => $venue->id]);
        $this->event($user, ['title' => 'Unlinked event']);

        $this->actingAs($user)->get(route('venues.show', $venue))
            ->assertOk()
            ->assertSee('Mall gig')
            ->assertDontSee('Unlinked event');
    }

    public function test_play_toggle_and_play_page(): void
    {
        $user = User::factory()->create();
        $event = $this->event($user, ['title' => 'Play me']);

        $this->actingAs($user)->post(route('events.play', $event))->assertRedirect();
        $this->assertDatabaseHas('event_user', ['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play']);

        $this->actingAs($user)->get('/play')->assertOk()->assertSee('Play me');

        $this->actingAs($user)->post(route('events.play', $event))->assertRedirect();
        $this->assertDatabaseMissing('event_user', ['event_id' => $event->id, 'user_id' => $user->id, 'type' => 'play']);
    }

    public function test_editors_pick_appears_on_index_and_api(): void
    {
        $user = User::factory()->create();
        $pick = $this->event($user, ['title' => 'Curated night', 'is_editors_pick' => true]);
        $this->event($user, ['title' => 'Regular event']);

        $this->actingAs($user)->get('/events')->assertOk()
            ->assertSee("Editor's picks", false)
            ->assertSee('Curated night');

        $this->actingAs($user)->get('/events?picks=1')->assertOk()
            ->assertSee('Curated night')
            ->assertDontSee('Regular event');

        Sanctum::actingAs($user);
        $this->getJson('/api/picks')->assertOk()
            ->assertJsonFragment(['title' => 'Curated night'])
            ->assertJsonMissing(['title' => 'Regular event']);
    }

    public function test_people_api_exposes_interests_and_online_presence(): void
    {
        $viewer = User::factory()->create();
        $person = User::factory()->create(['interests' => 'Football, coding, amapiano']);
        $person->forceFill(['last_seen_at' => now()])->saveQuietly();

        Sanctum::actingAs($viewer);
        $this->getJson('/api/people')->assertOk()
            ->assertJsonFragment([
                'id' => $person->id,
                'interests' => 'Football, coding, amapiano',
                'online' => true,
            ]);
    }

    public function test_weekend_endpoint_and_play_api(): void
    {
        $user = User::factory()->create();
        [$ws, $we] = Event::weekendRange();
        $in = $this->event($user, ['title' => 'Sat show', 'starts_at' => $ws->copy()->addHours(18)]);
        $this->event($user, ['title' => 'Far future', 'starts_at' => now()->addMonths(2)]);

        Sanctum::actingAs($user);
        $res = $this->getJson('/api/weekend')->assertOk();
        $this->assertStringContainsString('Sat show', json_encode($res->json('events')));
        $this->assertStringNotContainsString('Far future', json_encode($res->json('events')));

        $this->postJson("/api/events/{$in->id}/play")->assertOk()->assertJsonPath('in_play', true);
        $this->getJson('/api/play')->assertOk()
            ->assertJsonFragment(['title' => 'Sat show'])
            ->assertJsonPath('0.in_play', true);
    }

    public function test_events_index_orders_by_popularity(): void
    {
        $user = User::factory()->create();
        $cat = 'Sports & Games';
        $this->event($user, ['title' => 'Quiet event', 'starts_at' => now()->addDay(), 'category' => $cat]);
        $hit = $this->event($user, ['title' => 'Popular event', 'starts_at' => now()->addDays(5), 'category' => $cat]);

        foreach (range(1, 3) as $i) {
            DB::table('event_user')->insert([
                'event_id' => $hit->id, 'user_id' => User::factory()->create()->id,
                'type' => 'going', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // category filter hides the picks/weekend rails so only the grid order is asserted
        $this->actingAs($user)->get('/events?'.http_build_query(['category' => $cat]))->assertOk()
            ->assertSeeInOrder(['Popular event', 'Quiet event']);

        Sanctum::actingAs($user);
        $titles = collect($this->getJson('/api/events?'.http_build_query(['category' => $cat]))->json())
            ->pluck('title')->all();
        $this->assertSame(['Popular event', 'Quiet event'], array_values(array_intersect($titles, ['Popular event', 'Quiet event'])));
    }

    public function test_venues_api_and_event_venue_link(): void
    {
        $user = User::factory()->create();
        $venue = Venue::where('name', 'KICC Gardens')->firstOrFail();
        $event = $this->event($user, ['title' => 'Linked fest', 'venue_id' => $venue->id]);

        Sanctum::actingAs($user);
        $this->getJson('/api/venues')->assertOk()
            ->assertJsonFragment(['name' => 'KICC Gardens']);

        $this->getJson("/api/venues/{$venue->id}")->assertOk()
            ->assertJsonPath('venue.name', 'KICC Gardens')
            ->assertJsonFragment(['title' => 'Linked fest']);

        $this->getJson("/api/events/{$event->id}")->assertOk()
            ->assertJsonPath('venue_id', $venue->id)
            ->assertJsonPath('venue_place.name', 'KICC Gardens');

        // web event create accepts venue_id
        $uni = University::create(['name' => 'Test Uni']);
        $this->actingAs($user)->post('/events', [
            'title' => 'Web linked', 'category' => 'Parties & Entertainment',
            'starts_at' => now()->addDay()->format('Y-m-d H:i'),
            'venue' => 'KICC Gardens', 'venue_id' => $venue->id,
            'university_id' => $uni->id, 'eligibility' => 'all',
        ])->assertRedirect();
        $this->assertDatabaseHas('events', ['title' => 'Web linked', 'venue_id' => $venue->id]);
    }
}
