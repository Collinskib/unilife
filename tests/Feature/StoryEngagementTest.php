<?php

namespace Tests\Feature;

use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoryEngagementTest extends TestCase
{
    use RefreshDatabase;

    private function storyFor(User $user): Story
    {
        return Story::create([
            'user_id' => $user->id,
            'media' => 'stories/test.jpg',
            'media_type' => 'image',
        ]);
    }

    public function test_viewing_a_story_records_the_view(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['username' => 'owner_'.fake()->unique()->numberBetween(1000, 9999)]);
        $viewer = User::factory()->create(['username' => 'viewer_'.fake()->unique()->numberBetween(1000, 9999)]);
        $story = $this->storyFor($owner);

        $this->actingAs($viewer)
            ->postJson(route('stories.view', $story), [], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('views_count', 1);

        $this->assertDatabaseHas('story_views', ['story_id' => $story->id, 'user_id' => $viewer->id]);

        // owner can list viewers; stranger cannot
        $this->actingAs($owner)->getJson(route('stories.viewers', $story))
            ->assertOk()->assertJsonPath('viewers.0.username', $viewer->username);
        $this->actingAs(User::factory()->create())->getJson(route('stories.viewers', $story))
            ->assertForbidden();
    }

    public function test_followers_privacy_hides_story_from_non_followers(): void
    {
        $owner = User::factory()->create(['story_privacy' => 'followers']);
        $follower = User::factory()->create(['username' => 'follower_'.fake()->unique()->numberBetween(1000, 9999)]);
        $stranger = User::factory()->create(['username' => 'stranger_'.fake()->unique()->numberBetween(1000, 9999)]);
        $follower->following()->attach($owner->id);
        $story = $this->storyFor($owner);

        $profile = route('people.show', $owner->username ?? $owner->id);

        $this->actingAs($stranger)->get($profile)->assertOk()->assertDontSee('storyopen shrink-0', false);
        $this->actingAs($follower)->get($profile)->assertOk()->assertSee('storyopen shrink-0', false);

        // direct view endpoint also enforces it
        $this->actingAs($stranger)->postJson(route('stories.view', $story))
            ->assertForbidden();
        $this->actingAs($follower)->postJson(route('stories.view', $story))
            ->assertOk();
    }

    public function test_owner_can_delete_story(): void
    {
        $owner = User::factory()->create(['username' => 'owner_'.fake()->unique()->numberBetween(1000, 9999)]);
        $story = $this->storyFor($owner);

        $this->actingAs($owner)->deleteJson(route('stories.destroy', $story))
            ->assertOk();
        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
    }

    public function test_stories_feed_shows_own_and_followed_only(): void
    {
        $me = User::factory()->create(['username' => 'me_'.fake()->unique()->numberBetween(1000, 9999)]);
        $friend = User::factory()->create(['username' => 'fr_'.fake()->unique()->numberBetween(1000, 9999)]);
        $stranger = User::factory()->create(['username' => 'st_'.fake()->unique()->numberBetween(1000, 9999)]);
        $me->following()->attach($friend->id);
        $this->storyFor($me);
        $this->storyFor($friend);
        $this->storyFor($stranger);

        Sanctum::actingAs($me);
        $feed = $this->getJson('/api/stories')->assertOk()->json();
        $ownerIds = collect($feed)->pluck('user.id')->unique()->sort()->values()->all();
        $this->assertEqualsCanonicalizing([$me->id, $friend->id], $ownerIds);

        // web events page renders the rail
        $this->get(route('events.index', ['scope' => 'all']))->assertOk()
            ->assertSee('storyopen shrink-0', false);
    }

    public function test_api_story_views_and_privacy(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['username' => 'owner_'.fake()->unique()->numberBetween(1000, 9999)]);
        $viewer = User::factory()->create(['username' => 'viewer_'.fake()->unique()->numberBetween(1000, 9999)]);
        Sanctum::actingAs($viewer);

        // create own story via API
        $res = $this->post('/api/stories', [
            'media_type' => 'image',
            'media' => UploadedFile::fake()->image('s.jpg'),
        ]);
        // sanity: viewer can't view owner's story until it exists — create as owner instead
        Sanctum::actingAs($owner);
        $storyId = $this->post('/api/stories', [
            'media_type' => 'image',
            'media' => UploadedFile::fake()->image('s.jpg'),
        ])->assertCreated()->json('story.id');

        // viewer views it
        Sanctum::actingAs($viewer);
        $this->postJson("/api/stories/{$storyId}/view")->assertOk()->assertJsonPath('views_count', 1);

        // owner sees viewers + count in person payload
        Sanctum::actingAs($owner);
        $this->getJson("/api/people/{$viewer->id}")->assertOk(); // unrelated sanity
        $payload = $this->getJson("/api/people/{$owner->id}")->assertOk()->json('stories');
        $mine = collect($payload)->firstWhere('id', $storyId);
        $this->assertSame(1, $mine['views_count']);
        $this->assertTrue($mine['is_mine']);
        $this->assertCount(1, $mine['viewers']);
        $this->assertSame($viewer->username, $mine['viewers'][0]['username']);

        // viewers endpoint
        $this->getJson("/api/stories/{$storyId}/viewers")->assertOk()
            ->assertJsonPath('viewers.0.username', $viewer->username);

        // privacy: followers-only hides from stranger, updateMe sets it
        $this->patchJson('/api/me', ['story_privacy' => 'followers'])->assertOk()
            ->assertJsonPath('story_privacy', 'followers');
        Sanctum::actingAs($viewer);
        $this->getJson("/api/people/{$owner->id}")->assertOk()
            ->assertJsonPath('stories', []);
    }
}
