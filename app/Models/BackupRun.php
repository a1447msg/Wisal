<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupRun extends Model
{
    public $timestamps = false;

    protected $fillable = ['status', 'path', 'size', 'checksum', 'encrypted', 'verified_at', 'error', 'started_at', 'finished_at'];

    protected $casts = ['encrypted' => 'boolean', 'verified_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
}
