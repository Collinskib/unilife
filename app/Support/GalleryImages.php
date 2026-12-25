<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class GalleryImages
{
    /**
     * Store newly uploaded gallery files, merge them with retained existing
     * paths, and move the selected cover image to the front.
     *
     * @param  array<int, string>  $existing
     * @return array<int, string>|null
     */
    public static function store(Request $request, string $input, string $directory, array $existing = [], int $max = 5): ?array
    {
        $keptInput = $request->input('kept_images', []);
        if (! is_array($keptInput)) {
            $keptInput = [];
        }

        $items = [];
        foreach ($existing as $index => $path) {
            if ($path && in_array($path, $keptInput, true)) {
                $items[] = ['key' => 'existing:'.$index, 'path' => $path];
            }
        }

        $files = $request->file($input) ?: [];
        if ($files instanceof UploadedFile) {
            $files = [$files];
        }

        $slots = max(0, $max - count($items));
        $newIndex = 0;
        foreach (array_slice($files, 0, $slots) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $items[] = [
                'key' => 'new:'.$newIndex,
                'path' => ImageUploads::normalizeAndCompress($file)->store($directory, 'public'),
            ];
            $newIndex++;
        }

        if ($items === []) {
            foreach (array_filter($existing) as $removed) {
                if (! str_starts_with($removed, 'images/')) {
                    Storage::disk('public')->delete($removed);
                }
            }

            return null;
        }

        $coverKey = (string) $request->input('cover_key', '');
        $coverIndex = array_search($coverKey, array_column($items, 'key'), true);
        if ($coverIndex === false) {
            $coverIndex = 0;
        }

        $cover = $items[$coverIndex];
        unset($items[$coverIndex]);
        $ordered = array_slice(array_merge([$cover], array_values($items)), 0, $max);
        $paths = array_values(array_column($ordered, 'path'));

        foreach (array_diff($existing, $paths) as $removed) {
            if ($removed && ! str_starts_with($removed, 'images/')) {
                Storage::disk('public')->delete($removed);
            }
        }

        return $paths;
    }
}
