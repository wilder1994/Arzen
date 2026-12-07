<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\File;
use Illuminate\Support\Facades\File as FileFacade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Deja cualquier imagen subida en un formato que PhpWord y Dompdf aceptan (JPEG, PNG o GIF reales),
 * decidiendo por el contenido y no por la extensión. Nunca lanza: devuelve null si no puede usarla.
 */
final class DocumentImageNormalizer
{
    private const NATIVE_TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
    ];

    public function pathForFile(?File $file): ?string
    {
        if (! $file) {
            return null;
        }

        try {
            if (! Storage::disk($file->disk)->exists($file->path)) {
                return null;
            }

            return $this->normalize(Storage::disk($file->disk)->path($file->path));
        } catch (Throwable $exception) {
            Log::warning('No se pudo resolver la imagen del documento.', [
                'file_id' => $file->id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public function normalize(?string $path): ?string
    {
        if ($path === null || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $info = @getimagesize($path);
        if ($info === false) {
            return null;
        }

        $type = (int) $info[2];
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (isset(self::NATIVE_TYPES[$type])) {
            $expected = self::NATIVE_TYPES[$type];
            $matches = $extension === $expected || ($type === IMAGETYPE_JPEG && $extension === 'jpeg');

            return $matches ? $path : $this->convert($path, $expected);
        }

        return $this->convert($path, 'png');
    }

    /**
     * Copia JPEG reducida (lado mayor $maxEdge px) para informes con muchas fotos; si no se puede reducir devuelve la original normalizada.
     */
    public function resized(?string $path, int $maxEdge = 640): ?string
    {
        $normalized = $this->normalize($path);
        if ($normalized === null || ! extension_loaded('gd')) {
            return $normalized;
        }

        $info = @getimagesize($normalized);
        if ($info === false || max((int) $info[0], (int) $info[1]) <= $maxEdge) {
            return $normalized;
        }

        $directory = storage_path('app/tmp/normalized');
        $target = $directory.'/'.md5($normalized.'|'.filemtime($normalized).'|'.filesize($normalized).'|'.$maxEdge).'.jpg';
        if (is_file($target)) {
            return $target;
        }

        $contents = @file_get_contents($normalized);
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        if ($source === false) {
            return $normalized;
        }

        $ratio = $maxEdge / max((int) $info[0], (int) $info[1]);
        $width = max(1, (int) round($info[0] * $ratio));
        $height = max(1, (int) round($info[1] * $ratio));
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, (int) $info[0], (int) $info[1]);

        FileFacade::ensureDirectoryExists($directory);
        $saved = (bool) @imagejpeg($canvas, $target, 82);
        imagedestroy($source);
        imagedestroy($canvas);

        return $saved && is_file($target) ? $target : $normalized;
    }

    public function dataUri(?string $path): ?string
    {
        $normalized = $this->normalize($path);
        if ($normalized === null) {
            return null;
        }

        $contents = @file_get_contents($normalized);
        if ($contents === false) {
            return null;
        }

        $mime = @mime_content_type($normalized) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function blankImage(): string
    {
        $path = storage_path('app/tmp/blank.png');
        if (! file_exists($path)) {
            FileFacade::ensureDirectoryExists(dirname($path));
            file_put_contents($path, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/xcAAn8B9x2XWAAAAABJRU5ErkJggg=='
            ));
        }

        return $path;
    }

    private function convert(string $path, string $format): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $directory = storage_path('app/tmp/normalized');
        $target = $directory.'/'.md5($path.'|'.filemtime($path).'|'.filesize($path)).'.'.$format;
        if (is_file($target)) {
            return $target;
        }

        $contents = @file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if ($image === false) {
            return null;
        }

        FileFacade::ensureDirectoryExists($directory);

        $saved = match ($format) {
            'jpg' => $this->saveOnWhite($image, $target),
            'gif' => @imagegif($image, $target),
            default => $this->savePng($image, $target),
        };
        imagedestroy($image);

        return $saved && is_file($target) ? $target : null;
    }

    private function savePng(\GdImage $image, string $target): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return (bool) @imagepng($image, $target);
    }

    private function saveOnWhite(\GdImage $image, string $target): bool
    {
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        $saved = (bool) @imagejpeg($canvas, $target, 90);
        imagedestroy($canvas);

        return $saved;
    }
}
