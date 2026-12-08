<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Listing;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaUploadsAndDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_event_accepts_gallery_images_and_a_short_cover_video_then_owner_can_delete(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $university = University::create(['name' => 'Media University']);
        Sanctum::actingAs($user);

        $response = $this->post('/api/events', [
            'title' => 'Media Night',
            'category' => 'Parties & Entertainment',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'venue' => 'Main auditorium',
            'university_id' => $university->id,
            'eligibility' => 'all',
            'gallery_images' => [$this->pngUpload('first.png'), $this->pngUpload('second.png')],
            'cover_key' => 'new:1',
            'cover_video' => $this->mp4Upload('cover.mp4'),
            'cover_video_duration' => '8.5',
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'event.images')
            ->assertJsonCount(2, 'event.image_paths');
        $event = Event::firstOrFail();
        $this->assertNotNull($event->cover_video);
        $this->assertSame($event->gallery_images[0], $event->cover_image);
        Storage::disk('public')->assertExists($event->cover_video);
        Storage::disk('public')->assertExists($event->cover_image);

        $this->deleteJson("/api/events/{$event->id}")->assertOk();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        Storage::disk('public')->assertMissing($event->cover_video);
        Storage::disk('public')->assertMissing($event->cover_image);
    }

    public function test_api_listing_accepts_gallery_images_and_a_short_cover_video_then_owner_can_delete(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $university = University::create(['name' => 'Listing Media University']);
        Sanctum::actingAs($user);

        $response = $this->post('/api/listings', [
            'type' => 'service',
            'title' => 'Photography coverage',
            'price' => 1500,
            'price_unit' => 'session',
            'category' => 'Design & Tech',
            'university_id' => $university->id,
            'images' => [$this->pngUpload('listing-one.png'), $this->pngUpload('listing-two.png')],
            'cover_key' => 'new:0',
            'cover_video' => $this->mp4Upload('listing-cover.mp4'),
            'cover_video_duration' => '6',
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'listing.images')
            ->assertJsonCount(2, 'listing.image_paths');
        $listing = Listing::firstOrFail();
        $this->assertNotNull($listing->cover_video);
        Storage::disk('public')->assertExists($listing->cover_video);
        Storage::disk('public')->assertExists($listing->images[0]);

        $this->deleteJson("/api/listings/{$listing->id}")->assertOk();
        $this->assertDatabaseMissing('listings', ['id' => $listing->id]);
        Storage::disk('public')->assertMissing($listing->cover_video);
        Storage::disk('public')->assertMissing($listing->images[0]);
    }

    public function test_cover_videos_longer_than_ten_seconds_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $university = University::create(['name' => 'Duration University']);
        Sanctum::actingAs($user);

        $this->post('/api/events', [
            'title' => 'Long Video Event',
            'category' => 'Academic Events',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'venue' => 'Hall B',
            'university_id' => $university->id,
            'eligibility' => 'all',
            'cover_video' => $this->mp4Upload('too-long.mp4'),
            'cover_video_duration' => '10.6',
        ])->assertUnprocessable()->assertJsonValidationErrors(['cover_video_duration']);
    }

    public function test_api_event_update_reorders_retained_images_and_removes_cover_video(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $university = University::create(['name' => 'Edit Media University']);
        Sanctum::actingAs($user);

        $create = $this->post('/api/events', [
            'title' => 'Editable Media Night',
            'category' => 'Parties & Entertainment',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'venue' => 'Main auditorium',
            'university_id' => $university->id,
            'eligibility' => 'all',
            'gallery_images' => [$this->pngUpload('first.png'), $this->pngUpload('second.png')],
            'cover_video' => $this->mp4Upload('cover.mp4'),
            'cover_video_duration' => '8',
        ])->assertCreated();
        $event = Event::findOrFail($create->json('event.id'));
        [$first, $second] = $event->gallery_images;
        $video = $event->cover_video;

        $this->patchJson("/api/events/{$event->id}", [
            'title' => 'Editable Media Night',
            'category' => 'Parties & Entertainment',
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'venue' => 'Main auditorium',
            'university_id' => $university->id,
            'eligibility' => 'all',
            'kept_images' => [$second],
            'cover_key' => 'existing:1',
            'remove_cover_video' => true,
        ])->assertOk()
            ->assertJsonCount(1, 'event.image_paths')
            ->assertJsonPath('event.image_paths.0', $second)
            ->assertJsonPath('event.cover_video', null);

        $event->refresh();
        $this->assertSame([$second], $event->gallery_images);
        $this->assertSame($second, $event->cover_image);
        $this->assertNull($event->cover_video);
        Storage::disk('public')->assertExists($second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertMissing($video);

        $this->patchJson("/api/events/{$event->id}", [
            'title' => 'Editable Media Night',
            'category' => 'Parties & Entertainment',
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'venue' => 'Main auditorium',
            'university_id' => $university->id,
            'eligibility' => 'all',
            'gallery_touched' => true,
        ])->assertOk()->assertJsonPath('event.cover', null);

        $event->refresh();
        $this->assertNull($event->gallery_images);
        $this->assertNull($event->cover_image);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_non_owner_cannot_delete_an_event(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $university = University::create(['name' => 'Protected Events University']);
        $event = Event::create([
            'user_id' => $owner->id,
            'university_id' => $university->id,
            'title' => 'Protected event',
            'category' => 'Academic Events',
            'starts_at' => now()->addDay(),
            'venue' => 'Hall A',
            'eligibility' => 'all',
        ]);
        Sanctum::actingAs($other);

        $this->deleteJson("/api/events/{$event->id}")->assertForbidden();
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    private function pngUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png-upload');
        file_put_contents($path, hex2bin('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d49444154789c626001000000ffff03000006000557bfabd40000000049454e44ae426082'));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function mp4Upload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'mp4-upload');
        file_put_contents($path, hex2bin('000000206674797069736f6d0000020069736f6d69736f32617663316d7034310000000866726565'));

        return new UploadedFile($path, $name, 'video/mp4', null, true);
    }
}
