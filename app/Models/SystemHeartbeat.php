<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemHeartbeat extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'name';

    protected $keyType = 'string';

    protected $fillable = ['name', 'last_ran_at', 'meta'];

    protected $casts = ['last_ran_at' => 'datetime', 'meta' => 'array'];

    public static function beat(string $name, array $meta = []): void
    {
        static::query()->updateOrInsert(['name' => $name], ['last_ran_at' => now(), 'meta' => json_encode($meta)]);
    }
}
