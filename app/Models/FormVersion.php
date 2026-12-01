<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Immutable once locked: a version referenced by a submission can no longer
 * be edited, so stored answers keep their original meaning. Edits create a new version.
 */
class FormVersion extends Model
{
    protected $fillable = ['form_id', 'version', 'is_current', 'locked_at', 'created_by'];

    protected $casts = ['is_current' => 'boolean', 'locked_at' => 'datetime'];

    public function form()
    {
        return $this->belongsTo(Form::class);
    }

    public function fields()
    {
        return $this->hasMany(FormField::class)->orderBy('sort');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }
}
