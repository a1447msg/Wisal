<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Demo / sample records are created only by DemoSeeder (refused in production)
 * and are additionally excluded from every query in production as a safety net.
 */
trait HasDemoFlag
{
    public static function bootHasDemoFlag(): void
    {
        static::addGlobalScope('hide_demo_in_production', function (Builder $builder) {
            if (app()->isProduction()) {
                $builder->where($builder->getModel()->getTable() . '.is_demo', false);
            }
        });
    }

    public function initializeHasDemoFlag(): void
    {
        $this->casts['is_demo'] = 'boolean';
    }
}
