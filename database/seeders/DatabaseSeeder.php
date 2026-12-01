<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production-safe base data (idempotent). Demo data lives in DemoSeeder and
 * must be run explicitly: php artisan db:seed --class=DemoSeeder (refused in production).
 * No admin account is created here: use `php artisan wisal:create-admin`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            BaseTaxonomySeeder::class,
            BaseContentSeeder::class,
        ]);
    }
}
