<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Beneficiary extends Model
{
    use SoftDeletes;

    protected $fillable = ['full_name', 'name_key', 'phone', 'email', 'neighborhood_id', 'age_group_id', 'guardian_name', 'guardian_phone', 'guardian_relation', 'notes', 'anonymized_at'];

    protected $casts = ['anonymized_at' => 'datetime'];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function consents()
    {
        return $this->hasMany(Consent::class);
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class);
    }

    public function ageGroup()
    {
        return $this->belongsTo(AgeGroup::class);
    }

    public static function nameKey(string $name): string
    {
        $n = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
        // Normalize common Arabic letter variants so "أحمد" and "احمد" match.
        $n = strtr($n, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '']);
        $n = preg_replace('/[\x{064B}-\x{0652}]/u', '', $n); // remove diacritics

        return mb_substr($n, 0, 191);
    }

    public function isAnonymized(): bool
    {
        return $this->anonymized_at !== null;
    }
}
