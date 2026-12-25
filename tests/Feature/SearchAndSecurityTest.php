<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Listing;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function university(): University
    {
        return University::create([
            'name' => 'University of Nairobi',
            'short_name' => 'UoN',
            'slug' => 'uon',
            'type' => 'university',
        ]);
    }

    private function member(University $university): User
    {
        return User::factory()->create([
            'university_id' => $university->id,
            'course' => 'BSc Computer Science',
        ]);
    }

    public function test_unified_search_finds_listings_not_only_events(): void
    {
        $university = $this->university();
        $user = $this->member($university);

        Listing::create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'title' => 'Phone accessories bundle',
            'description' => 'Chargers, cases and earphones in good condition.',
            'price' => 900,
            'category' => 'Electronics',
            'condition' => 'used',
            'status' => 'active',
            'images' => [],
        ]);

        $this->actingAs($user)
            ->get('/search?q=phone')
            ->assertOk()
            ->assertSee('Phone accessories bundle')
            ->assertSee('Marketplace');
    }

    public function test_unified_search_finds_events_people_and_study_materials(): void
    {
        $university = $this->university();
        $user = $this->member($university);

        Event::create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'title' => ' calculus revision ',
            'description' => 'Group revision for calculus.',
            'category' => 'Academic Events',
            'starts_at' => now()->addDays(2),
            'venue' => 'Library',
            'status' => 'active',
        ]);
        User::factory()->create(['name' => 'Calculus Mentor', 'profile_visibility' => 'public']);

        $response = $this->actingAs($user)->get('/search?q=calculus');

        $response->assertOk()
            ->assertSee('calculus revision')
            ->assertSee('Calculus Mentor');
    }

    public function test_search_requires_login(): void
    {
        $this->get('/search?q=phone')->assertRedirect(route('login'));
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_event_start_cannot_be_in_the_past(): void
    {
        $university = $this->university();
        $user = $this->member($university);

        $response = $this->actingAs($user)->post('/events', [
            'title' => 'Yesterday Party',
            'category' => 'Parties & Entertainment',
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'venue' => 'Hall',
            'university_id' => $university->id,
            'eligibility' => 'own_university',
        ]);

        $response->assertSessionHasErrors('starts_at');
    }

    public function test_past_events_report_ended_status(): void
    {
        $university = $this->university();
        $user = $this->member($university);

        $event = Event::create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'title' => 'Past Mixer',
            'description' => 'Already happened.',
            'category' => 'Cultural Festivals',
            'starts_at' => now()->subDays(3),
            'venue' => 'Hall',
            'status' => 'active',
        ]);

        $this->assertTrue($event->hasEnded());
        $this->assertSame('ended', $event->displayStatus());
    }

    public function test_overnight_event_time_range_shows_end_date(): void
    {
        $event = new Event([
            'starts_at' => now()->setTime(18, 10),
            'ends_at' => now()->addDay()->setTime(10, 9),
        ]);

        $this->assertStringContainsString(
            $event->ends_at->format('D, j M'),
            $event->timeRangeLabel()
        );
    }
}
