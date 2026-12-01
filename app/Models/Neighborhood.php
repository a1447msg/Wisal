<?php

namespace App\Models;

use App\Models\Concerns\HasDemoFlag;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Neighborhood extends Model
{
    use HasDemoFlag, HasTranslations;

    protected array $translatable = ['name', 'area', ];

    protected $fillable = ['slug', 'name', 'area', 'sort', 'is_active', 'is_demo'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function label(?string $locale = null): string
    {
        return $this->tr('name', $locale) ?? $this->tr('name', 'ar') ?? $this->slug;
    }
}
