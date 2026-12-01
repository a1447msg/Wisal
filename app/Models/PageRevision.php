<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['page_id', 'user_id', 'snapshot', 'note'];

    protected $casts = ['snapshot' => 'array', 'created_at' => 'datetime'];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
