<?php

namespace App\Filament\Resources\Forms;

use App\Models\Form;
use App\Models\FormVersion;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Saves the edited field list. If the current version is locked (already used
 * by submissions), a NEW version is created so old answers keep their meaning.
 */
class FormVersioning
{
    public static function fieldsState(Form $form): array
    {
        $version = $form->currentVersion()->with('fields')->first();

        return $version ? $version->fields->map(fn ($f) => [
            'key' => $f->key,
            'type' => $f->type->value,
            'is_required' => $f->is_required,
            'label' => $f->label,
            'help' => $f->help,
            'validation_message' => $f->validation_message,
            'options' => $f->options ?? [],
        ])->values()->all() : [];
    }

    public static function save(Form $form, array $fields): FormVersion
    {
        return DB::transaction(function () use ($form, $fields) {
            $current = $form->currentVersion()->lockForUpdate()->first();
            $normalized = [];
            $seen = [];
            foreach (array_values($fields) as $i => $f) {
                $key = $f['key'] ?? null;
                if (! $key || isset($seen[$key])) {
                    $key = FormResource::newFieldKey();
                }
                $seen[$key] = true;
                $normalized[] = [
                    'key' => $key,
                    'type' => $f['type'] instanceof \BackedEnum ? $f['type']->value : $f['type'],
                    'is_required' => (bool) ($f['is_required'] ?? false),
                    'label' => $f['label'] ?? [],
                    'help' => $f['help'] ?? null,
                    'validation_message' => $f['validation_message'] ?? null,
                    'options' => in_array($f['type'] instanceof \BackedEnum ? $f['type']->value : $f['type'], ['select', 'multiselect'], true) ? array_values($f['options'] ?? []) : null,
                    'sort' => $i,
                ];
            }

            if ($current && self::sameFields($current, $normalized)) {
                return $current;
            }

            if (! $current || $current->isLocked()) {
                $form->versions()->update(['is_current' => false]);
                $version = $form->versions()->create([
                    'version' => ((int) $form->versions()->max('version')) + 1,
                    'is_current' => true,
                    'created_by' => auth()->id(),
                ]);
                Audit::log('form.version_created', $form, ['version' => $version->version]);
            } else {
                $version = $current;
                $version->fields()->delete();
            }
            foreach ($normalized as $f) {
                $version->fields()->create($f);
            }

            return $version;
        });
    }

    private static function sameFields(FormVersion $v, array $normalized): bool
    {
        $existing = $v->fields()->get()->map(fn ($f) => [
            'key' => $f->key, 'type' => $f->type->value, 'is_required' => $f->is_required, 'label' => $f->label,
            'help' => $f->help, 'validation_message' => $f->validation_message, 'options' => $f->options, 'sort' => $f->sort,
        ])->all();

        return json_encode($existing) === json_encode($normalized);
    }
}
