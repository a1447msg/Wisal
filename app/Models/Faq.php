<?php

namespace App\Models;

use App\Models\Concerns\HasDemoFlag;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\SanitizesHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasDemoFlag, HasTranslations, SanitizesHtml;

    protected array $htmlAttributes = ['answer'];

    protected array $translatable = ['question', 'answer'];

    protected array $requiredTranslatable = ['question', 'answer'];

    protected $fillable = ['question', 'answer', 'group', 'is_visible', 'en_enabled', 'is_demo', 'sort'];

    protected $casts = ['is_visible' => 'boolean', 'en_enabled' => 'boolean'];

    public function scopeVisibleIn(Builder $q, string $locale): Builder
    {
        $q->where('is_visible', true)->orderBy('sort')->orderBy('id');
        if ($locale !== 'ar') {
            $q->where('en_enabled', true)->whereNotNull('question->' . $locale)->where('question->' . $locale, '!=', '');
        }

        return $q;
    }
}
