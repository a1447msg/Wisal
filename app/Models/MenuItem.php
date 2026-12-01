<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasTranslations;

    protected array $translatable = ['label'];

    protected $fillable = ['location', 'parent_id', 'label', 'link_type', 'page_id', 'url', 'open_in_new_tab', 'is_visible', 'sort'];

    protected $casts = ['open_in_new_tab' => 'boolean', 'is_visible' => 'boolean'];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }
}
