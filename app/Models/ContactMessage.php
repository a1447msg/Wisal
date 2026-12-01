<?php

namespace App\Models;

use App\Enums\InboxStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactMessage extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'phone', 'email', 'subject', 'message', 'status', 'internal_notes', 'locale', 'ip_hash'];

    protected $casts = ['status' => InboxStatus::class];

    public function consents()
    {
        return $this->morphMany(Consent::class, 'consentable');
    }
}
