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

class Event extends Model
{
    use HasDemoFlag, HasFactory, HasTranslations, IsOffering, Publishable, SoftDeletes, TracksAuthor, SanitizesHtml;

    protected array $htmlAttributes = ['description', 'conditions'];

    protected array $translatable = ['title', 'summary', 'description', 'conditions', 'location_name', 'schedule_text', 'seo_description'];

    protected $fillable = ['program_id', 'starts_at', 'ends_at', 'slug', 'title', 'summary', 'description', 'conditions', 'image_id', 'category_id', 'location_name', 'location_url', 'schedule_text', 'capacity', 'registration_mode', 'registration_opens_at', 'registration_closes_at', 'waitlist_enabled', 'requires_guardian', 'form_id', 'seo_description', 'status', 'published_at', 'en_enabled', 'is_featured', 'is_demo', 'sort', 'created_by', 'updated_by'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected function pivotPrefix(): string
    {
        return 'event';
    }

    public function url(?string $locale = null): string
    {
        return route('events.show', ['locale' => $locale ?? app()->getLocale(), 'slug' => $this->slug]);
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)?->isPast() ?? false;
    }

    public function scopeUpcoming(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where(fn ($w) => $w->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))->orderBy('starts_at');
    }

    public function scopePast(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where('starts_at', '<', now())->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '<', now()))->orderByDesc('starts_at');
    }
}
