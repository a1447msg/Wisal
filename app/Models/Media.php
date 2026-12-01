<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Media extends Model
{
    use HasTranslations, SoftDeletes;

    protected $table = 'media';

    protected array $translatable = ['title', 'description', 'alt'];

    protected $fillable = ['disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height', 'title', 'description', 'alt', 'uploaded_by'];

    public function isPublic(): bool
    {
        return $this->disk === 'public';
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /** Public files get a direct URL; private files only a short-lived signed route. */
    public function url(): ?string
    {
        if ($this->isPublic()) {
            return Storage::disk('public')->url($this->path);
        }

        return URL::temporarySignedRoute('media.private', now()->addMinutes(10), ['media' => $this->getKey()]);
    }

    public function altText(?string $locale = null): string
    {
        return $this->tr('alt', $locale) ?? $this->tr('title', $locale) ?? '';
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
