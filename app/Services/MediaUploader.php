<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores an uploaded media file on the public disk and returns a spec the
 * gateway can send by URL. The URL is built from the current request host so it
 * is reachable by the gateway (which fetches the file over HTTP).
 */
class MediaUploader
{
    /**
     * @return array{type: string, url: string, filename: string, mimetype: ?string}
     */
    public function store(UploadedFile $file, int $userId, Request $request): array
    {
        $path = $file->store("uploads/{$userId}", 'public'); // e.g. uploads/1/abc.jpg
        $mime = $file->getMimeType();

        return [
            'type' => $this->typeFromMime($mime),
            'url' => $request->getSchemeAndHttpHost().'/storage/'.$path,
            'filename' => $file->getClientOriginalName() ?: basename($path),
            'mimetype' => $mime,
        ];
    }

    private function typeFromMime(?string $mime): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') => 'image',
            str_starts_with((string) $mime, 'video/') => 'video',
            str_starts_with((string) $mime, 'audio/') => 'audio',
            default => 'document',
        };
    }
}
