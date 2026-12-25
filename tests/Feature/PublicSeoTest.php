<?php

namespace Tests\Feature;

use App\Models\County;
use App\Models\Event;
use App\Models\Listing;
use App\Models\SeoVisit;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoTest extends TestCase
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

    private function eventFor(University $university, array $attributes = []): Event
    {
        return Event::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'university_id' => $university->id,
            'title' => 'Campus Open Mic',
            'description' => 'A public student showcase with music, poetry and comedy. Attendees should arrive early because seating is limited and the venue may restrict entry after the start time.',
            'category' => 'Cultural Festivals',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(2),
            'venue' => 'Main Campus Hall',
            'status' => 'active',
        ], $attributes));
    }

    private function listingFor(University $university, array $attributes = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'university_id' => $university->id,
            'title' => 'Used economics textbooks',
            'description' => 'A complete economics textbook set in good condition, with clean pages, no missing covers, and pickup near campus after classes. The price is lower because one book has light pencil notes.',
            'price' => 1200,
            'category' => 'Books',
            'condition' => 'used',
            'status' => 'active',
            'images' => [],
        ], $attributes));
    }

    public function test_homepage_has_valid_organization_and_website_schema(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $schemas = array_map(fn ($json) => json_decode(html_entity_decode($json), true), $matches[1] ?? []);

        $this->assertNotEmpty($schemas);
        foreach ($schemas as $schema) {
            $this->assertIsArray($schema);
            $this->assertSame('https://schema.org', $schema['@context'] ?? null);
        }
        $this->assertContains('Organization', array_column($schemas, '@type'));
        $this->assertContains('WebSite', array_column($schemas, '@type'));
    }

    public function test_homepage_shows_upcoming_public_events_to_guests(): void
    {
        $event = $this->eventFor($this->university());

        $this->get('/')->assertOk()
            ->assertSee('See what\'s happening before you sign up.', false)
            ->assertSee('Campus Open Mic')
            ->assertSee(route('public.events.show', $event), false)
            ->assertSee('Free');
    }

    public function test_homepage_hides_cancelled_and_past_events(): void
    {
        $university = $this->university();
        $this->eventFor($university, ['title' => 'Visible Campus Event']);
        $this->eventFor($university, ['title' => 'Cancelled Campus Event', 'status' => 'cancelled']);
        $this->eventFor($university, [
            'title' => 'Expired Campus Event',
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subWeek()->addHours(2),
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Visible Campus Event')
            ->assertDontSee('Cancelled Campus Event')
            ->assertDontSee('Expired Campus Event');
    }

    public function test_homepage_loads_ga4_when_measurement_id_is_configured(): void
    {
        config(['services.ga4.measurement_id' => 'G-TEST123']);

        $this->get('/')->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST123', false)
            ->assertSee("gtag('config'", false);
    }

    public function test_university_index_and_detail_are_publicly_accessible_with_seo_metadata(): void
    {
        $university = $this->university();

        $this->get('/universities')->assertOk()
            ->assertSee('Kenyan University Student Communities', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('University of Nairobi');

        $this->get('/universities/uon')->assertOk()
            ->assertSee('University of Nairobi student life', false)
            ->assertSee('Student life at UoN')
            ->assertSee('CollegeOrUniversity', false)
            ->assertSee(route('public.universities.show', $university), false);
    }

    public function test_active_event_is_public_and_has_event_schema(): void
    {
        $event = $this->eventFor($this->university());

        $this->get('/campus-events/'.$event->id)->assertOk()
            ->assertSee('Campus Open Mic')
            ->assertSee('"@type":"Event"', false)
            ->assertSee('index,follow', false)
            ->assertSee(route('public.events.show', $event), false);
    }

    public function test_expired_or_cancelled_event_is_noindexed_but_does_not_error(): void
    {
        $event = $this->eventFor($this->university(), [
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->subWeek()->addHours(2),
        ]);

        $this->get('/campus-events/'.$event->id)->assertOk()
            ->assertSee('noindex,follow', false)
            ->assertSee('Past event');
    }

    public function test_thin_or_inactive_listing_is_noindexed(): void
    {
        $listing = $this->listingFor($this->university(), ['description' => 'Good books.']);

        $this->get('/marketplace/'.$listing->id)->assertOk()
            ->assertSee('noindex,follow', false)
            ->assertSee('not indexable', false);
    }

    public function test_substantive_active_listing_is_indexable_and_has_product_schema(): void
    {
        $listing = $this->listingFor($this->university());

        $this->get('/marketplace/'.$listing->id)->assertOk()
            ->assertSee('index,follow', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('KSh 1,200');
    }

    public function test_guides_tools_sitemap_and_robots_are_public(): void
    {
        $this->get('/student-guides')->assertOk()->assertSee('Student guides');
        $this->get('/student-guides/student-accommodation-kenya')->assertOk()
            ->assertSee('Student Accommodation in Kenya')
            ->assertSee('"@type":"Article"', false);
        $this->get('/tools/student-budget-calculator')->assertOk()
            ->assertSee('Student budget calculator')
            ->assertSee('calculateBudget', false);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->headers->get('content-type');
        $this->assertStringContainsString('xml', $sitemap);
        $this->get('/sitemap.xml')->assertSee('/student-guides', false)->assertDontSee('/messages', false);

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap:', $robots);
        $this->assertStringContainsString('Disallow: /messages', $robots);
        $this->assertStringContainsString('Disallow: /profile', $robots);

        $htaccess = file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('!^unilife\\.co\\.ke$', $htaccess);
        $this->assertStringContainsString('https://unilife.co.ke/$1 [R=301,L]', $htaccess);
    }

    public function test_private_application_routes_still_require_authentication(): void
    {
        foreach (['/events', '/sell', '/messages', '/profile', '/study'] as $path) {
            $response = $this->get($path);
            $this->assertTrue($response->isRedirect(), $path.' should redirect guests');
            $this->assertStringContainsString('/login', $response->headers->get('Location'));
        }
    }

    public function test_public_landing_page_tracks_search_referrer_without_personal_data(): void
    {
        $university = $this->university();

        $this->withHeader('referer', 'https://www.google.co.ke/search?q=university+life+in+kenya')
            ->get('/universities/uon')
            ->assertOk();

        $this->assertDatabaseHas('seo_visits', [
            'landing_path' => '/universities/uon',
            'content_type' => 'university',
            'university_id' => $university->id,
            'channel' => 'organic',
            'search_engine' => 'Google',
            'referrer_host' => 'www.google.co.ke',
        ]);
        $this->assertDatabaseMissing('seo_visits', ['referrer_host' => 'www.google.co.ke/search?q=university+life+in+kenya']);
    }

    public function test_search_engine_bots_are_not_counted_as_visitors(): void
    {
        $this->university();

        $this->withServerVariables(['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'])
            ->withHeader('referer', 'https://www.google.co.ke/')
            ->get('/universities/uon')
            ->assertOk();

        $this->withServerVariables(['HTTP_USER_AGENT' => 'curl/8.0'])
            ->withHeader('referer', 'https://www.google.co.ke/')
            ->get('/universities/uon')
            ->assertOk();

        $this->assertSame(0, SeoVisit::count());
    }

    public function test_registration_conversion_is_attributed_to_landing_visit(): void
    {
        $university = $this->university();
        $county = County::create(['name' => 'Nairobi', 'code' => 47]);

        $this->withHeader('referer', 'https://www.google.com/search')
            ->get('/universities/uon')
            ->assertOk();
        $this->get('/student-guides/student-accommodation-kenya')->assertOk();
        $visit = SeoVisit::firstOrFail();
        $this->assertSame('/universities/uon', $visit->landing_path);
        $this->assertSame('/student-guides/student-accommodation-kenya', $visit->last_path);
        $this->assertSame(2, $visit->pageviews);

        $this->post('/register', [
            'name' => 'SEO Conversion Test',
            'email' => 'seo-conversion@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'university_id' => $university->id,
            'county_id' => $county->id,
            'course' => 'BSc Computer Science',
            'year_of_study' => 1,
            'terms' => 'on',
            'age_confirmation' => 'on',
        ])->assertRedirect();

        $this->assertNotNull($visit->fresh()->converted_user_id);
        $this->artisan('seo:report', ['--days' => 7])
            ->expectsOutputToContain('Organic search summary')
            ->assertSuccessful();
    }

    public function test_new_universities_receive_unique_slugs_automatically(): void
    {
        $first = University::create(['name' => 'Example University', 'short_name' => 'EU']);
        $second = University::create(['name' => 'Example University', 'short_name' => 'EU']);

        $this->assertSame('eu', $first->slug);
        $this->assertSame('eu-2', $second->slug);
    }
}
