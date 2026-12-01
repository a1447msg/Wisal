<?php

namespace App\Models\Concerns;

use App\Services\Html;

/**
 * Sanitizes bilingual rich-text attributes listed in $htmlAttributes on save.
 * Output is sanitized again at render time (defense in depth).
 */
trait SanitizesHtml
{
    public static function bootSanitizesHtml(): void
    {
        static::saving(function ($model) {
            foreach ($model->htmlAttributes ?? [] as $attr) {
                if ($model->isDirty($attr)) {
                    $model->setAttribute($attr, Html::cleanBilingual($model->getAttribute($attr)));
                }
            }
        });
    }
}
