<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;

class RegistrationStatusChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['registration_id', 'from_status', 'to_status', 'user_id', 'note'];

    protected $casts = ['from_status' => RegistrationStatus::class, 'to_status' => RegistrationStatus::class, 'created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
