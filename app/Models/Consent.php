<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consent extends Model
{
    protected $fillable = ['beneficiary_id', 'consentable_type', 'consentable_id', 'type', 'granted', 'text_snapshot', 'text_hash', 'locale', 'granted_at'];

    protected $casts = ['granted' => 'boolean', 'granted_at' => 'datetime'];

    public function consentable()
    {
        return $this->morphTo();
    }
}
