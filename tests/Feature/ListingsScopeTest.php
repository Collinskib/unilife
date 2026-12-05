<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingReview;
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

    public function test_api_meta_exposes_marketplace_types(): void
    {
        $this->getJson('/api/meta')->assertOk()
            ->assertJsonPath('listing_types.service', 'Services')
            ->assertJsonPath('listing_types.housing', 'Housing')
            ->assertJsonPath('listing_categories_by_type.service.0', 'Tutoring & Lessons')
            ->assertJsonPath('listing_price_units.hour', '/hr')
            ->assertJsonPath('listing_price_units_by_type.service', ['fixed', 'hour', 'session']);
    }

    public function test_api_listing_lifecycle_endpoints(): void
    {
        $user = User::factory()->create();
        $uni = University::create(['name' => 'Test Uni']);
        $listing = $this->listingAt($uni->id, 'Editable item');
        $listing->update(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        // is_mine now resolves correctly
        $this->getJson("/api/listings/{$listing->id}")->assertOk()
            ->assertJsonPath('is_mine', true);

        $this->patchJson("/api/listings/{$listing->id}", [
            'title' => 'Renamed item', 'price' => 750, 'category' => 'Books',
            'condition' => 'new', 'university_id' => $listing->university_id,
        ])->assertOk()->assertJsonPath('listing.title', 'Renamed item');

        $this->postJson("/api/listings/{$listing->id}/sold")->assertOk()
            ->assertJsonPath('is_sold', true);
        $this->postJson("/api/listings/{$listing->id}/sold")->assertOk()
            ->assertJsonPath('is_sold', false);

        // another user cannot mutate it
        Sanctum::actingAs(User::factory()->create());
        $this->patchJson("/api/listings/{$listing->id}", [
            'title' => 'Hijack', 'price' => 1, 'category' => 'Books',
            'condition' => 'new', 'university_id' => $listing->university_id,
        ])->assertForbidden();

        Sanctum::actingAs($user);
        $this->deleteJson("/api/listings/{$listing->id}")->assertOk();
        $this->assertDatabaseMissing('listings', ['id' => $listing->id]);
    }

    public function test_api_listing_reviews_flow(): void
    {
        $seller = User::factory()->create();
        $uni = University::create(['name' => 'Review Uni']);
        $listing = Listing::create([
            'user_id' => $seller->id, 'university_id' => $uni->id,
            'title' => 'Reviewable', 'price' => 100, 'status' => 'active',
        ]);
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);

        // seller cannot review own listing
        Sanctum::actingAs($seller);
        $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 5])
            ->assertForbidden();

        Sanctum::actingAs($buyer);
        $res = $this->postJson("/api/listings/{$listing->id}/reviews", [
            'rating' => 4, 'body' => 'Solid seller',
        ])->assertCreated()->assertJsonPath('review.rating', 4);
        $reviewId = $res->json('review.id');

        // upsert on second review
        $this->postJson("/api/listings/{$listing->id}/reviews", ['rating' => 5])
            ->assertCreated()->assertJsonPath('review.rating', 5);
        $this->assertSame(1, ListingReview::where('listing_id', $listing->id)->count());

        // listing show exposes reviews + aggregates
        $this->getJson("/api/listings/{$listing->id}")->assertOk()
            ->assertJsonPath('reviews_count', 1)
            ->assertJsonPath('average_rating', 5)
            ->assertJsonPath('my_review.rating', 5)
            ->assertJsonCount(1, 'reviews');

        // seller replies; stranger cannot
        Sanctum::actingAs($seller);
        $this->postJson("/api/listings/{$listing->id}/reviews/{$reviewId}/reply", ['reply' => 'Thanks!'])
            ->assertOk()->assertJsonPath('review.seller_reply', 'Thanks!');
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/listings/{$listing->id}/reviews/{$reviewId}/reply", ['reply' => 'nope'])
            ->assertForbidden();

        // reviewer deletes; other user cannot
        Sanctum::actingAs($buyer);
        $this->deleteJson("/api/listings/{$listing->id}/reviews/{$reviewId}")->assertOk();
        $this->assertDatabaseMissing('listing_reviews', ['id' => $reviewId]);
    }
}
