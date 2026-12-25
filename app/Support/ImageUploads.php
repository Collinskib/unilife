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

    /**
     * Downscale and re-encode large uploads to WebP so cards never serve
     * multi-megabyte originals. Uses the ImageMagick binary when available
     * and returns the input untouched when conversion is not possible —
     * uploads must never fail because compression did.
     */
    public static function compress(UploadedFile $file, int $maxDimension = 1600): UploadedFile
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: '';

        // Keep animated GIFs and already-small files as they are.
        if ($ext === 'gif' || $mime === 'image/gif') {
            return $file;
        }
        if (! str_starts_with($mime, 'image/')) {
            return $file;
        }

        $bin = self::magickBinary();
        if (! $bin) {
            return $file;
        }

        $in = $file->getRealPath();
        $out = tempnam(sys_get_temp_dir(), 'webp').'.webp';
        $resize = sprintf('-resize %dx%d>', $maxDimension, $maxDimension);
        $cmd = $bin === 'magick'
            ? sprintf('magick %s -auto-orient %s -strip -quality 82 %s', escapeshellarg($in), $resize, escapeshellarg($out))
            : sprintf('convert %s -auto-orient %s -strip -quality 82 %s', escapeshellarg($in), $resize, escapeshellarg($out));
        @shell_exec($cmd.' 2>/dev/null');

        if (! is_file($out) || filesize($out) === 0) {
            @unlink($out);

            return $file;
        }

        // Never replace an image with a larger file than the original.
        if (filesize($out) >= $file->getSize() && $ext === 'webp') {
            @unlink($out);

            return $file;
        }

        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.webp';

        return new UploadedFile($out, $name, 'image/webp', null, true);
    }

    /**
     * Normalize (HEIC) then compress — the standard pipeline for user uploads.
     */
    public static function normalizeAndCompress(UploadedFile $file, int $maxDimension = 1600): UploadedFile
    {
        return self::compress(self::normalize($file), $maxDimension);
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
