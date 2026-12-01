<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $fillable = ['reference', 'registrable_type', 'registrable_id', 'beneficiary_id', 'form_version_id', 'status', 'submitted_locale', 'internal_notes', 'decided_by', 'decided_at', 'dedupe_key', 'notification_status', 'ip_hash'];

    protected $casts = ['status' => RegistrationStatus::class, 'decided_at' => 'datetime'];

    public function registrable()
    {
        return $this->morphTo()->withTrashed();
    }

    public function beneficiary()
    {
        return $this->belongsTo(Beneficiary::class)->withTrashed();
    }

    public function formVersion()
    {
        return $this->belongsTo(FormVersion::class);
    }

    public function answers()
    {
        return $this->hasMany(RegistrationAnswer::class);
    }

    public function statusChanges()
    {
        return $this->hasMany(RegistrationStatusChange::class)->latest('id');
    }

    public function consents()
    {
        return $this->morphMany(Consent::class, 'consentable');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    public function offeringTitle(?string $locale = null): string
    {
        $r = $this->registrable;

        return $r ? ($r->tr('title', $locale) ?? $r->tr('title', 'ar') ?? '') : '—';
    }
}
