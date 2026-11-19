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
        $source = $this->load($file);

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $x = intdiv($width - $side, 2);
        $y = intdiv($height - $side, 2);

        $canvas = $this->blankCanvas($size, $size);
        imagecopyresampled($canvas, $source, 0, 0, $x, $y, $size, $size, $side, $side);

        return $this->save($canvas, $folder, 82);
    }

    
    public function storeFit(UploadedFile $file, string $folder, int $maxSide = 1600): string
    {
        $source = $this->load($file);

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = $this->blankCanvas($newWidth, $newHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $this->save($canvas, $folder, 85);
    }

    
    private function load(UploadedFile $file): GdImage
    {
        $realPath = $file->getRealPath();
        $raw = $realPath ? file_get_contents($realPath) : false;
        $source = $raw === false ? false : @imagecreatefromstring($raw);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('Not a valid image.');
        }

        return $this->applyOrientation($source, $realPath);
    }

    private function blankCanvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));

        return $canvas;
    }

    
    private function save(GdImage $canvas, string $folder, int $quality): string
    {
        ob_start();
        $ok = imagewebp($canvas, null, $quality);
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