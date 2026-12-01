<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationAnswer extends Model
{
    protected $fillable = ['registration_id', 'form_field_id', 'field_key', 'label_snapshot', 'value', 'value_label_snapshot'];

    protected $casts = ['label_snapshot' => 'array', 'value_label_snapshot' => 'array'];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->label_snapshot[$locale] ?? $this->label_snapshot['ar'] ?? $this->field_key;
    }

    public function displayValue(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if (is_array($this->value_label_snapshot) && $this->value_label_snapshot !== []) {
            return implode('، ', array_map(fn ($l) => $l[$locale] ?? $l['ar'] ?? '', $this->value_label_snapshot));
        }

        return (string) $this->value;
    }
}
