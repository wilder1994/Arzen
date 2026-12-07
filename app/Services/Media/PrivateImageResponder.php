<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega imágenes guardadas en disco SIN exponer nunca una URL pública del almacenamiento.
 * Toda imagen debe pasar por una ruta autenticada que llame a este servicio tras autorizar.
 */
final class PrivateImageResponder
{
    private const FALLBACK_MIME = 'image/jpeg';

    public function respond(?File $file, bool $noStore = false): StreamedResponse
    {
        abort_if($file === null, 404);

        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);

        return $disk->response(
            $file->path,
            $this->safeName($file),
            [
                'Content-Type' => $this->imageMime($file),
                'Cache-Control' => $noStore ? 'private, no-store, max-age=0' : 'private, max-age=300',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'none'; sandbox",
            ],
            'inline',
        );
    }

    private function imageMime(File $file): string
    {
        $mime = (string) $file->mime_type;

        return str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml' ? $mime : self::FALLBACK_MIME;
    }

    private function safeName(File $file): string
    {
        $extension = pathinfo($file->path, PATHINFO_EXTENSION) ?: 'jpg';

        return 'foto-'.$file->id.'.'.preg_replace('/[^a-z0-9]/i', '', $extension);
    }
}
