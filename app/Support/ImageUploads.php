<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class ImageUploads
{
    /**
     * Re-encode HEIC/HEIF uploads to JPEG so every browser/app can display them.
     * Returns the original file untouched when it isn't HEIC or when no
     * ImageMagick binary with HEIC support is available.
     */
    public static function normalize(UploadedFile $file): UploadedFile
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: '';
        $isHeic = in_array($ext, ['heic', 'heif'], true)
            || in_array($mime, ['image/heic', 'image/heif'], true);
        if (! $isHeic) {
            return $file;
        }

        $bin = self::magickBinary();
        if (! $bin) {
            return $file;
        }

        $in = $file->getRealPath();
        $out = tempnam(sys_get_temp_dir(), 'heic').'.jpg';
        $cmd = $bin === 'magick'
            ? sprintf('magick %s -auto-orient %s', escapeshellarg($in), escapeshellarg($out))
            : sprintf('convert %s -auto-orient %s', escapeshellarg($in), escapeshellarg($out));
        @shell_exec($cmd.' 2>/dev/null');

        if (! is_file($out) || filesize($out) === 0) {
            @unlink($out);

            return $file;
        }

        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.jpg';

        return new UploadedFile($out, $name, 'image/jpeg', null, true);
    }

    private static function magickBinary(): ?string
    {
        foreach (['magick', 'convert'] as $bin) {
            $path = trim((string) @shell_exec('command -v '.$bin.' 2>/dev/null'));
            if ($path !== '') {
                return $bin;
            }
        }

        return null;
    }
}
