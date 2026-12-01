<?php

namespace App\Models;

use App\Models\Concerns\HasDemoFlag;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\TracksAuthor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasDemoFlag, HasTranslations, Publishable, SoftDeletes, TracksAuthor;

    protected array $translatable = ['title', 'description'];

    protected $fillable = ['title', 'description', 'doc_type', 'year', 'media_id', 'status', 'published_at', 'en_enabled', 'is_demo', 'sort', 'created_by'];

    public function media()
    {
        return $this->belongsTo(Media::class);
    }
}
