<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Enums\RegistrationStatus;
use App\Exceptions\CapacityExceededException;
use App\Jobs\SendRegistrationReceivedNotification;
use App\Models\Beneficiary;
use App\Models\Consent;
use App\Models\FormVersion;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for registrations. Independent from HTTP and Filament so it
 * can serve a future API or beneficiary portal.
 *
 * Rules:
 *  - A submission is only RECEIVED (status "new"). Acceptance is a separate, explicit decision.
 *  - The request is committed first; notifications are dispatched after commit,
 *    so a mail failure never loses the request nor changes its status.
 *  - Seats are counted from ACCEPTED registrations only; acceptance runs inside a
 *    transaction holding a row lock on the offering to prevent over-booking.
 */
class RegistrationService
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * @throws ValidationException
     */
    public function submit(Model $offering, array $input, string $locale = 'ar', ?string $ip = null): Registration
    {
        if (! $offering->isPublished() || ! $offering->acceptsSubmissions()) {
            throw ValidationException::withMessages(['registration' => __('site.registration.not_open')]);
        }

        $schema = new RegistrationFormSchema($offering);
        $version = $schema->formVersion();
        $data = Validator::make($input, $schema->rules($version), $schema->messages($version), $schema->attributes($version))->validate();

        $registration = DB::transaction(function () use ($offering, $data, $locale, $ip, $version) {
            $beneficiary = $this->resolveBeneficiary($data, (bool) $offering->requires_guardian);

            $dedupe = $this->dedupeKey($offering, $beneficiary->id);
            if (Registration::query()->where('dedupe_key', $dedupe)->exists()) {
                throw ValidationException::withMessages(['full_name' => __('site.registration.duplicate')]);
            }

            if ($version && ! $version->isLocked()) {
                $version->forceFill(['locked_at' => now()])->save();
            }

            try {
                $registration = Registration::query()->create([
                    'reference' => $this->newReference(),
                    'registrable_type' => $offering->getMorphClass(),
                    'registrable_id' => $offering->getKey(),
                    'beneficiary_id' => $beneficiary->id,
                    'form_version_id' => $version?->id,
                    'status' => RegistrationStatus::New,
                    'submitted_locale' => $locale,
                    'dedupe_key' => $dedupe,
                    'notification_status' => 'pending',
                    'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
                ]);
            } catch (QueryException $e) {
                if ($this->isUniqueViolation($e)) {
                    throw ValidationException::withMessages(['full_name' => __('site.registration.duplicate')]);
                }
                throw $e;
            }

            $this->storeAnswers($registration, $version, $data['answers'] ?? []);
            $this->storeConsents($registration, $beneficiary, $data, $locale, (bool) $offering->requires_guardian);

            $registration->statusChanges()->create(['from_status' => null, 'to_status' => RegistrationStatus::New, 'note' => 'submitted']);

            return $registration;
        });

        SendRegistrationReceivedNotification::dispatch($registration->id)->afterCommit();

        return $registration;
    }

    /**
     * @throws CapacityExceededException|\DomainException
     */
    public function changeStatus(Registration $registration, RegistrationStatus $to, ?User $actor = null, ?string $note = null): Registration
    {
        return DB::transaction(function () use ($registration, $to, $actor, $note) {
            /** @var Model $offering */
            $offeringClass = Relation::getMorphedModel($registration->registrable_type) ?? $registration->registrable_type;
            $offering = $offeringClass::withTrashed()->withoutGlobalScopes()->whereKey($registration->registrable_id)->lockForUpdate()->firstOrFail();
            $fresh = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $from = $fresh->status;

            if ($from === $to) {
                return $fresh;
            }
            if (! $from->canTransitionTo($to)) {
                throw new \DomainException(__('admin.registrations.invalid_transition', ['from' => $from->getLabel(), 'to' => $to->getLabel()]));
            }

            if ($to === RegistrationStatus::Accepted && $offering->capacity !== null) {
                $accepted = Registration::query()
                    ->where('registrable_type', $fresh->registrable_type)
                    ->where('registrable_id', $fresh->registrable_id)
                    ->where('status', RegistrationStatus::Accepted->value)
                    ->count();
                if ($accepted >= $offering->capacity) {
                    throw new CapacityExceededException(__('admin.registrations.capacity_full', ['capacity' => $offering->capacity]));
                }
            }

            $dedupe = $to->isActive() ? $this->dedupeKey($offering, $fresh->beneficiary_id) : null;
            if ($dedupe && Registration::query()->where('dedupe_key', $dedupe)->whereKeyNot($fresh->id)->exists()) {
                throw new \DomainException(__('admin.registrations.duplicate_active'));
            }

            $fresh->forceFill([
                'status' => $to,
                'dedupe_key' => $dedupe,
                'decided_by' => $actor?->id,
                'decided_at' => now(),
            ])->save();

            $fresh->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $actor?->id,
                'note' => $note,
            ]);

            Audit::log('registration.status_changed', $fresh, ['from' => $from->value, 'to' => $to->value, 'note' => $note]);

            return $fresh;
        });
    }

    public function dedupeKey(Model $offering, int $beneficiaryId): string
    {
        return $offering->getMorphClass() . ':' . $offering->getKey() . ':' . $beneficiaryId;
    }

    /**
     * Phone alone is not an identity: the same phone with a different name
     * (e.g. two siblings using a parent's phone) yields different beneficiaries.
     */
    public function resolveBeneficiary(array $data, bool $withGuardian): Beneficiary
    {
        $phone = Phone::normalize($data['phone']);
        $nameKey = Beneficiary::nameKey($data['full_name']);

        $beneficiary = Beneficiary::query()
            ->where('phone', $phone)
            ->where('name_key', $nameKey)
            ->whereNull('anonymized_at')
            ->lockForUpdate()
            ->first();

        $attributes = array_filter([
            'email' => $data['email'] ?? null,
            'neighborhood_id' => $data['neighborhood_id'] ?? null,
            'age_group_id' => $data['age_group_id'] ?? null,
        ], fn ($v) => filled($v));

        if ($withGuardian) {
            $attributes += [
                'guardian_name' => $data['guardian_name'],
                'guardian_phone' => Phone::normalize($data['guardian_phone']),
                'guardian_relation' => $data['guardian_relation'],
            ];
        }

        if ($beneficiary) {
            $beneficiary->fill($attributes)->save();

            return $beneficiary;
        }

        return Beneficiary::query()->create($attributes + [
            'full_name' => trim($data['full_name']),
            'name_key' => $nameKey,
            'phone' => $phone,
        ]);
    }

    private function storeAnswers(Registration $registration, ?FormVersion $version, array $answers): void
    {
        if (! $version) {
            return;
        }
        foreach ($version->fields as $field) {
            $raw = $answers[$field->key] ?? null;
            if ($raw === null || $raw === '' || $raw === []) {
                continue;
            }
            $valueLabels = null;
            if ($field->type->hasOptions()) {
                $selected = (array) $raw;
                $valueLabels = [];
                foreach ((array) $field->options as $opt) {
                    if (in_array((string) ($opt['value'] ?? ''), array_map('strval', $selected), true)) {
                        $valueLabels[] = $opt['label'] ?? ['ar' => $opt['value']];
                    }
                }
                $value = implode(',', $selected);
            } elseif ($field->type === FieldType::Checkbox) {
                $value = $raw ? '1' : '0';
            } elseif ($field->type === FieldType::Phone) {
                $value = Phone::normalize($raw);
            } else {
                $value = (string) $raw;
            }
            $registration->answers()->create([
                'form_field_id' => $field->id,
                'field_key' => $field->key,
                'label_snapshot' => $field->label,
                'value' => $value,
                'value_label_snapshot' => $valueLabels,
            ]);
        }
    }

    private function storeConsents(Registration $registration, Beneficiary $beneficiary, array $data, string $locale, bool $withGuardian): void
    {
        $types = ['privacy' => true, 'marketing' => (bool) ($data['marketing_consent'] ?? false)];
        if ($withGuardian) {
            $types['guardian'] = true;
        }
        foreach ($types as $type => $granted) {
            $text = $this->settings->text('consent.' . $type . '_text', $locale, true) ?? '';
            Consent::query()->create([
                'beneficiary_id' => $beneficiary->id,
                'consentable_type' => $registration->getMorphClass(),
                'consentable_id' => $registration->id,
                'type' => $type,
                'granted' => $granted,
                'text_snapshot' => $text,
                'text_hash' => hash('sha256', $text),
                'locale' => $locale,
                'granted_at' => now(),
            ]);
        }
    }

    /** Non-sequential reference; it reveals nothing about the beneficiary. */
    public function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'WS-' . $code;
        } while (Registration::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        return in_array($e->errorInfo[1] ?? null, [1062, 19], true) || Str::contains($e->getMessage(), ['Duplicate entry', 'UNIQUE constraint']);
    }
}
