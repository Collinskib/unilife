<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CoverVideos
{
    public const MAX_SECONDS = 10.5;

    /**
     * Validation rules for the optional short cover video and the browser or
     * mobile client's measured duration in seconds.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(bool $required = false): array
    {
        return [
            'cover_video' => array_filter([
                $required ? 'required' : 'nullable',
                'file',
                'mimetypes:video/mp4,video/quicktime,video/webm,video/x-m4v',
                'max:20480',
            ]),
            'cover_video_duration' => [
                'nullable',
                'required_with:cover_video',
                'numeric',
                'min:0.1',
                'max:'.self::MAX_SECONDS,
            ],
            'remove_cover_video' => ['nullable', 'boolean'],
        ];
    }

    public static function store(Request $request, string $directory, ?string $existing = null): ?string
    {
        if ($request->hasFile('cover_video')) {
            self::delete($existing);

            return $request->file('cover_video')->store($directory, 'public');
        }

        if ($request->boolean('remove_cover_video')) {
            self::delete($existing);

            return null;
        }

        return $existing;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
