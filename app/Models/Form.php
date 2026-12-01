<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Form extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'description'];

    public function versions()
    {
        return $this->hasMany(FormVersion::class)->orderByDesc('version');
    }

    public function currentVersion()
    {
        return $this->hasOne(FormVersion::class)->where('is_current', true);
    }
}
