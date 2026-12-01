<?php

namespace App\Models\Concerns;

trait TracksAuthor
{
    public static function bootTracksAuthor(): void
    {
        static::creating(function ($model) {
            if (auth()->check() && $model->isFillable('created_by')) {
                $model->created_by ??= auth()->id();
            }
        });
        static::saving(function ($model) {
            if (auth()->check() && $model->isFillable('updated_by')) {
                $model->updated_by = auth()->id();
            }
        });
    }
}
