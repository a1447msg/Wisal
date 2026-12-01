<?php

namespace App\Models;

use App\Enums\FieldType;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class FormField extends Model
{
    use HasTranslations;

    protected array $translatable = ['label', 'help', 'validation_message'];

    protected $fillable = ['form_version_id', 'key', 'type', 'label', 'help', 'options', 'validation_message', 'is_required', 'sort'];

    protected $casts = ['type' => FieldType::class, 'options' => 'array', 'is_required' => 'boolean'];

    public function version()
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    /** @return array<string,string> value => localized label */
    public function optionLabels(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $out = [];
        foreach ((array) $this->options as $opt) {
            if (! isset($opt['value'])) {
                continue;
            }
            $out[(string) $opt['value']] = $opt['label'][$locale] ?? $opt['label']['ar'] ?? (string) $opt['value'];
        }

        return $out;
    }
}
