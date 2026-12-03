<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Re-encodes uploaded images to PNG (max side, transparency kept): strips metadata and anything hidden in the original. */
final class ImageStore
{
    public static function png(UploadedFile $file, string $dir, string $prefix, int $max = 800): ?string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            return null;
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($dst, null, 7);
        $png = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        $path = trim($dir, '/').'/'.$prefix.'-'.Str::lower(Str::random(16)).'.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    public static function delete(?string $path, string $dir): void
    {
        if ($path && str_starts_with($path, trim($dir, '/').'/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }
}
