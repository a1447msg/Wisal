<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Validated media storage. SVG and any executable/script types are rejected
 * (SVG can carry scripts). Images: jpg/png/webp/gif. Documents: pdf, docx, xlsx, pptx.
 */
class MediaLibrary
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public const DOCUMENT_MIMES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    public const MAX_KB = 10240;

    public static function acceptedMimes(): array
    {
        return array_merge(self::IMAGE_MIMES, self::DOCUMENT_MIMES);
    }

    /** Register a file Filament already stored on a disk, re-checking its real type. */
    public static function register(string $disk, string $path, ?string $originalName = null, array $attributes = []): Media
    {
        $storage = Storage::disk($disk);
        $mime = $storage->mimeType($path) ?: 'application/octet-stream';
        if (! in_array($mime, self::acceptedMimes(), true)) {
            $storage->delete($path);
            throw new \InvalidArgumentException(__('admin.media.rejected_type', ['type' => $mime]));
        }
        $size = $storage->size($path);
        $width = $height = null;
        if (in_array($mime, self::IMAGE_MIMES, true)) {
            $info = @getimagesize($storage->path($path));
            if ($info === false) {
                $storage->delete($path);
                throw new \InvalidArgumentException(__('admin.media.rejected_type', ['type' => $mime]));
            }
            [$width, $height] = $info;
        }

        return Media::query()->create($attributes + [
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($originalName ?? basename($path), 250, ''),
            'mime_type' => $mime,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'uploaded_by' => auth()->id(),
        ]);
    }
}
