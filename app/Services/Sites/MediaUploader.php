<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\SiteMedia;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores a customer's picture. Every upload is decoded and drawn again as a new WebP file, so what is served
 * is always a plain image: no hidden script or other content, no camera or GPS details, and no huge files.
 */
class MediaUploader
{
    public const MAX_EDGE = 2000;

    /** Logos are shown small (about 44px high, wider for wide logos), so they are kept small too. */
    public const LOGO_EDGE = 600;

    public const MAX_PER_SITE = 200;

    private const DISK = 'local';

    public function store(Site $site, UploadedFile $file, int $maxEdge = self::MAX_EDGE): SiteMedia
    {
        if ($site->media()->count() >= self::MAX_PER_SITE) {
            throw ValidationException::withMessages(['file' => 'You can keep up to '.self::MAX_PER_SITE.' pictures. Delete some you no longer use first.']);
        }

        $image = $this->decode($file);
        $image = $this->orient($image, $file);
        $image = $this->shrink($image, $maxEdge);

        ob_start();
        imagewebp($image, null, 82);
        $bytes = (string) ob_get_clean();
        [$width, $height] = [imagesx($image), imagesy($image)];
        imagedestroy($image);

        $id = strtolower((string) Str::ulid());
        $path = 'site-media/'.$site->id.'/'.strtolower($id).'.webp';
        Storage::disk(self::DISK)->put($path, $bytes);

        $media = new SiteMedia([
            'path' => $path, 'mime' => 'image/webp', 'width' => $width, 'height' => $height, 'bytes' => strlen($bytes),
            'original_name' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 150) ?: null,
        ]);
        $media->id = $id;
        $media->site()->associate($site);
        $media->save();

        return $media;
    }

    public function delete(SiteMedia $media): void
    {
        Storage::disk(self::DISK)->delete($media->path);
        $media->delete();
    }

    public function absolutePath(SiteMedia $media): string
    {
        return Storage::disk(self::DISK)->path($media->path);
    }

    private function decode(UploadedFile $file): GdImage
    {
        $info = @getimagesize($file->getRealPath());
        // Refuse pictures that would need too much memory to open (decompression bombs).
        if ($info === false || $info[0] * $info[1] > 40_000_000) {
            throw ValidationException::withMessages(['file' => 'This picture could not be read. Use a JPG, PNG or WebP under 40 megapixels.']);
        }
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['file' => 'This picture could not be read. Use a JPG, PNG or WebP.']);
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /** Phone photos are often stored sideways with a note saying which way is up. */
    private function orient(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }
        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function shrink(GdImage $image, int $maxEdge): GdImage
    {
        [$w, $h] = [imagesx($image), imagesy($image)];
        $scale = min(1, $maxEdge / max($w, $h));
        if ($scale >= 1) {
            return $image;
        }
        $resized = imagescale($image, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)), IMG_BICUBIC);
        if ($resized === false) {
            return $image;
        }
        imagedestroy($image);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        return $resized;
    }
}
