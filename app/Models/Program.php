<?php

namespace App\Models;

use App\Models\Concerns\HasDemoFlag;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\SanitizesHtml;
use App\Models\Concerns\IsOffering;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\TracksAuthor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasDemoFlag, HasFactory, HasTranslations, IsOffering, Publishable, SoftDeletes, TracksAuthor, SanitizesHtml;

    protected array $htmlAttributes = ['description', 'conditions'];

    protected array $translatable = ['title', 'summary', 'description', 'conditions', 'location_name', 'schedule_text', 'seo_description'];

    protected $fillable = ['kind', 'starts_on', 'ends_on', 'slug', 'title', 'summary', 'description', 'conditions', 'image_id', 'category_id', 'location_name', 'location_url', 'schedule_text', 'capacity', 'registration_mode', 'registration_opens_at', 'registration_closes_at', 'waitlist_enabled', 'requires_guardian', 'form_id', 'seo_description', 'status', 'published_at', 'en_enabled', 'is_featured', 'is_demo', 'sort', 'created_by', 'updated_by'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    protected function pivotPrefix(): string
    {
        return 'program';
    }

    public function url(?string $locale = null): string
    {
        return route('programs.show', ['locale' => $locale ?? app()->getLocale(), 'slug' => $this->slug]);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->endOfDay()->isPast();
    }
}
