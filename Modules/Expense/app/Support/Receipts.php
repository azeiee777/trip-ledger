<?php

namespace Modules\Expense\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Trip\Models\Trip;

/**
 * Photos and PDFs of bills. They live on the private disk, outside the web
 * root, and are only served through a route that checks who is asking.
 * Replaced or removed receipts stay on disk, so nothing is ever lost.
 */
class Receipts
{
    public const RULES = ['nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf'];

    private const MAX_SIDE = 2000;

    public static function disk()
    {
        return Storage::disk('local');
    }

    public function store(UploadedFile $file, Trip $trip): string
    {
        $folder = 'receipts/'.$trip->id;
        $mime = $file->getMimeType();

        // Drawing the photo again drops hidden data such as the GPS location
        // and anything that is not really an image.
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && $jpeg = $this->reencode($file->getRealPath())) {
            $path = $folder.'/'.Str::random(40).'.jpg';
            self::disk()->put($path, $jpeg);

            return $path;
        }

        return self::disk()->putFile($folder, $file);
    }

    public static function mimeOf(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'heic', 'heif' => 'image/heic',
            default => 'image/jpeg',
        };
    }

    private function reencode(string $source): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }

        // Decoding needs about 4 bytes a pixel; very large images are kept as they are
        $size = @getimagesize($source);

        if (! $size || $size[0] * $size[1] > 24_000_000) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($source));

        if (! $image) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($width, $height));

        if ($scale < 1) {
            $image = imagescale($image, (int) round($width * $scale), (int) round($height * $scale)) ?: $image;
        }

        // The camera notes which way up it was held; that note is lost with the
        // rest of the hidden data, so turn the picture itself
        $turn = match (function_exists('exif_read_data') ? (@exif_read_data($source)['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        if ($turn) {
            $image = imagerotate($image, $turn, 0) ?: $image;
        }

        // JPEG has no transparency and would turn it black
        $page = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($page, 0, 0, imagecolorallocate($page, 255, 255, 255));
        imagecopy($page, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($page, null, 82);

        return ob_get_clean() ?: null;
    }
}
