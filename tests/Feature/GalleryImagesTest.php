<?php

namespace Tests\Feature;

use App\Support\GalleryImages;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryImagesTest extends TestCase
{
    public function test_it_merges_retained_images_with_uploads_and_moves_the_cover_first(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('events/removed.jpg', 'removed');
        $request = Request::create('/', 'POST', [
            'kept_images' => ['events/kept-a.jpg', 'events/kept-b.jpg', 'events/not-in-gallery.jpg'],
            'cover_key' => 'new:1',
        ], [], [
            'gallery_images' => [
                $this->uploadedImage('one.jpg', 'first upload'),
                $this->uploadedImage('two.jpg', 'cover upload'),
            ],
        ]);

        $result = GalleryImages::store($request, 'gallery_images', 'events', [
            'events/kept-a.jpg',
            'events/removed.jpg',
            'events/kept-b.jpg',
        ]);

        $this->assertCount(4, $result);
        $this->assertSame('cover upload', Storage::disk('public')->get($result[0]));
        $this->assertSame('events/kept-a.jpg', $result[1]);
        $this->assertSame('events/kept-b.jpg', $result[2]);
        $this->assertSame('first upload', Storage::disk('public')->get($result[3]));
        Storage::disk('public')->assertMissing('events/removed.jpg');
    }

    public function test_it_caps_total_images_including_retained_images(): void
    {
        Storage::fake('public');

        $request = Request::create('/', 'POST', [
            'kept_images' => ['listings/one.jpg', 'listings/two.jpg'],
        ], [], [
            'images' => [
                $this->uploadedImage('new-one.jpg', 'new one'),
                $this->uploadedImage('new-two.jpg', 'new two'),
                $this->uploadedImage('new-three.jpg', 'new three'),
            ],
        ]);

        $result = GalleryImages::store($request, 'images', 'listings', [
            'listings/one.jpg',
            'listings/two.jpg',
        ], 3);

        $this->assertCount(3, $result);
        $this->assertSame('listings/one.jpg', $result[0]);
        $this->assertSame('listings/two.jpg', $result[1]);
        $this->assertSame('new one', Storage::disk('public')->get($result[2]));
    }

    public function test_it_returns_null_when_no_images_are_retained_or_uploaded(): void
    {
        Storage::fake('public');

        $request = Request::create('/', 'POST');

        $this->assertNull(GalleryImages::store($request, 'images', 'listings'));
    }

    private function uploadedImage(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'gallery-test');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }
}
