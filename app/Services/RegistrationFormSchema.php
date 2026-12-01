<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\AgeGroup;
use App\Models\FormField;
use App\Models\FormVersion;
use App\Models\Neighborhood;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Builds the validation rules and field list for a program/event registration.
 * Used by the public site and reusable by a future API / beneficiary portal.
 */
class RegistrationFormSchema
{
    public function __construct(public readonly Model $offering) {}

    public function formVersion(): ?FormVersion
    {
        return $this->offering->form?->currentVersion()->with('fields')->first();
    }

    /** @return Collection<int, FormField> */
    public function customFields(): Collection
    {
        return $this->formVersion()?->fields ?? new Collection;
    }

    public function requiresGuardian(): bool
    {
        return (bool) $this->offering->requires_guardian;
    }

    public function hasNeighborhoods(): bool
    {
        return Neighborhood::query()->where('is_active', true)->exists();
    }

    public function hasAgeGroups(): bool
    {
        return AgeGroup::query()->where('is_active', true)->exists();
    }

    public function rules(?FormVersion $version = null): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                if (! Phone::isValid($value)) {
                    $fail(__('site.validation.phone'));
                }
            }],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'neighborhood_id' => [$this->hasNeighborhoods() ? 'required' : 'nullable', 'integer', Rule::exists('neighborhoods', 'id')->where('is_active', true)],
            'age_group_id' => [$this->hasAgeGroups() ? 'required' : 'nullable', 'integer', Rule::exists('age_groups', 'id')->where('is_active', true)],
            'privacy_consent' => ['accepted'],
            'marketing_consent' => ['nullable', 'boolean'],
            'answers' => ['nullable', 'array'],
        ];

        if ($this->requiresGuardian()) {
            $rules += [
                'guardian_name' => ['required', 'string', 'min:3', 'max:120'],
                'guardian_phone' => ['required', 'string', 'max:20', function ($attr, $value, $fail) {
                    if (! Phone::isValid($value)) {
                        $fail(__('site.validation.phone'));
                    }
                }],
                'guardian_relation' => ['required', 'string', 'max:50'],
                'guardian_consent' => ['accepted'],
            ];
        }

        $fields = $version ? $version->fields : $this->customFields();
        foreach ($fields as $field) {
            $key = 'answers.' . $field->key;
            $req = $field->is_required ? 'required' : 'nullable';
            $rules[$key] = match ($field->type) {
                FieldType::Text => [$req, 'string', 'max:255'],
                FieldType::Textarea => [$req, 'string', 'max:2000'],
                FieldType::Email => [$req, 'email:rfc', 'max:150'],
                FieldType::Phone => [$req, 'string', 'max:20', function ($a, $v, $fail) {
                    if (filled($v) && ! Phone::isValid($v)) {
                        $fail(__('site.validation.phone'));
                    }
                }],
                FieldType::Select => [$req, 'string', Rule::in(array_keys($field->optionLabels()))],
                FieldType::MultiSelect => [$req, 'array'],
                FieldType::Checkbox => [$field->is_required ? 'accepted' : 'nullable', 'boolean'],
            };
            if ($field->type === FieldType::MultiSelect) {
                $rules[$key . '.*'] = ['string', Rule::in(array_keys($field->optionLabels()))];
            }
        }

        return $rules;
    }

    /** Field-specific custom validation messages configured by the admin. */
    public function messages(?FormVersion $version = null): array
    {
        $messages = [];
        foreach (($version ? $version->fields : $this->customFields()) as $field) {
            if ($msg = $field->tr('validation_message')) {
                $messages['answers.' . $field->key . '.*'] = $msg;
                foreach (['required', 'accepted', 'email', 'in', 'max', 'string', 'array'] as $r) {
                    $messages['answers.' . $field->key . '.' . $r] = $msg;
                }
            }
        }

        return $messages;
    }

    public function attributes(?FormVersion $version = null): array
    {
        $attrs = [
            'full_name' => __('site.form.full_name'),
            'phone' => __('site.form.phone'),
            'email' => __('site.form.email'),
            'neighborhood_id' => __('site.form.neighborhood'),
            'age_group_id' => __('site.form.age_group'),
            'privacy_consent' => __('site.form.privacy_consent'),
            'guardian_name' => __('site.form.guardian_name'),
            'guardian_phone' => __('site.form.guardian_phone'),
            'guardian_relation' => __('site.form.guardian_relation'),
            'guardian_consent' => __('site.form.guardian_consent'),
        ];
        foreach (($version ? $version->fields : $this->customFields()) as $field) {
            $attrs['answers.' . $field->key] = $field->tr('label') ?? $field->tr('label', 'ar') ?? $field->key;
        }

        return $attrs;
    }
}
