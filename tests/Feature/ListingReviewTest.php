<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingReview;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingReviewTest extends TestCase
{
    use RefreshDatabase;

    private function listingFor(User $seller): Listing
    {
        return Listing::create([
            'user_id' => $seller->id,
            'university_id' => University::create(['name' => 'Test University'])->id,
            'title' => 'Used textbook',
            'price' => 500,
            'status' => 'active',
        ]);
    }

    public function test_buyer_can_review_a_listing_once_and_update_it(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->actingAs($buyer)->post("/sell/{$listing->id}/reviews", [
            'rating' => 4, 'body' => 'Great condition',
        ])->assertRedirect();

        $this->assertDatabaseHas('listing_reviews', [
            'listing_id' => $listing->id, 'user_id' => $buyer->id, 'rating' => 4,
        ]);

        $this->actingAs($buyer)->post("/sell/{$listing->id}/reviews", [
            'rating' => 5, 'body' => 'Even better than expected',
        ]);

        $this->assertSame(1, ListingReview::count());
        $this->assertSame(5, ListingReview::first()->rating);
    }

    public function test_seller_cannot_review_own_listing(): void
    {
        $seller = User::factory()->create();
        $listing = $this->listingFor($seller);

        $this->actingAs($seller)->post("/sell/{$listing->id}/reviews", [
            'rating' => 5,
        ])->assertForbidden();

        $this->assertDatabaseCount('listing_reviews', 0);
    }

    public function test_seller_can_reply_and_only_seller_can_reply(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $listing = $this->listingFor($seller);
        $review = ListingReview::create([
            'listing_id' => $listing->id, 'user_id' => $buyer->id, 'rating' => 3,
        ]);

        $this->actingAs($other)->post("/sell/{$listing->id}/reviews/{$review->id}/reply", [
            'reply' => 'hi',
        ])->assertForbidden();

        $this->actingAs($seller)->post("/sell/{$listing->id}/reviews/{$review->id}/reply", [
            'reply' => 'Thanks for the feedback!',
        ])->assertRedirect();

        $review->refresh();
        $this->assertSame('Thanks for the feedback!', $review->seller_reply);
        $this->assertNotNull($review->seller_reply_at);
    }

    public function test_buyer_can_delete_own_review_but_not_others(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $listing = $this->listingFor($seller);
        $review = ListingReview::create([
            'listing_id' => $listing->id, 'user_id' => $buyer->id, 'rating' => 2,
        ]);

        $this->actingAs($other)->delete("/sell/{$listing->id}/reviews/{$review->id}")->assertForbidden();
        $this->actingAs($buyer)->delete("/sell/{$listing->id}/reviews/{$review->id}")->assertRedirect();
        $this->assertDatabaseCount('listing_reviews', 0);
    }
}
