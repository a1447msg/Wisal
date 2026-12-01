<?php

namespace App\Models;

use App\Models\Concerns\HasDemoFlag;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\SanitizesHtml;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\TracksAuthor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasDemoFlag, HasTranslations, Publishable, SoftDeletes, TracksAuthor, SanitizesHtml;

    protected array $htmlAttributes = ['body'];

    protected array $translatable = ['title', 'excerpt', 'body', 'seo_description'];

    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'image_id', 'category_id', 'seo_description', 'status', 'published_at', 'en_enabled', 'is_demo', 'created_by', 'updated_by'];

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function url(?string $locale = null): string
    {
        return route('news.show', ['locale' => $locale ?? app()->getLocale(), 'slug' => $this->slug]);
    }
}
