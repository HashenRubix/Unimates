<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageSanitizer
{
    
    public function storeSquare(UploadedFile $file, string $folder, int $size = 512): string
    {
        $realPath = $file->getRealPath();
        $raw = $realPath ? file_get_contents($realPath) : false;
        $source = $raw === false ? false : @imagecreatefromstring($raw);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('Not a valid image.');
        }

        $source = $this->applyOrientation($source, $realPath);

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $x = intdiv($width - $side, 2);
        $y = intdiv($height - $side, 2);

        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, $x, $y, $size, $size, $side, $side);

        ob_start();
        $ok = imagewebp($canvas, null, 82);
        $data = ob_get_clean();

        if (! $ok || $data === '' || $data === false) {
            throw new RuntimeException('Could not process the image.');
        }

        $path = $folder . '/' . Str::random(40) . '.webp';
        Storage::disk('local')->put($path, $data);

        return $path;
    }

    
    private function applyOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}