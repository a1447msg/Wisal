<?php

namespace App\Services;

use Mews\Purifier\Facades\Purifier;

/**
 * Rich-text sanitizer: strips scripts, event handlers, iframes, styles and any
 * markup outside a small allow-list. Applied when saving AND when rendering.
 */
class Html
{
    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        return (string) Purifier::clean($html, 'wisal');
    }

    /** Sanitize every locale of a bilingual value. */
    public static function cleanBilingual(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        foreach ($value as $locale => $html) {
            $value[$locale] = is_string($html) ? self::clean($html) : $html;
        }

        return $value;
    }
}
