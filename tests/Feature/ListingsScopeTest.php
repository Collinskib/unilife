<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListingsScopeTest extends TestCase
{
    use RefreshDatabase;

    private function listingAt(int $universityId, string $title): Listing
    {
        return Listing::create([
            'user_id' => User::factory()->create()->id,
            'university_id' => $universityId,
            'title' => $title,
            'price' => 500,
            'status' => 'active',
        ]);
    }

    public function test_marketplace_shows_all_universities_by_default(): void
    {
        $other = University::create(['name' => 'Other University']);
        $user = User::factory()->create(['university_id' => $other->id]);
        $home = University::create(['name' => 'Home University']);
        $this->listingAt($home->id, 'Textbooks for sale');

        $this->actingAs($user)->get('/sell')->assertOk()->assertSee('Textbooks for sale');
        $this->actingAs($user)->get('/sell?scope=campus')->assertDontSee('Textbooks for sale');
        $this->actingAs($user)->get('/sell?scope=all')->assertSee('Textbooks for sale');
    }

    public function test_api_listings_default_to_all_universities(): void
    {
        $other = University::create(['name' => 'Other University']);
        $user = User::factory()->create(['university_id' => $other->id]);
        $home = University::create(['name' => 'Home University']);
        $this->listingAt($home->id, 'API visible item');
        Sanctum::actingAs($user);

        $this->getJson('/api/listings')->assertOk()
            ->assertJsonFragment(['title' => 'API visible item']);
        $this->getJson('/api/listings?scope=campus')->assertOk()
            ->assertJsonMissing(['title' => 'API visible item']);
    }
}
