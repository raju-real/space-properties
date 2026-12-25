<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Kept for old instructions: "php artisan db:seed --class=DemoSeeder" now loads the new demo data.
 * Prefer "php artisan crm:demo-reset" (backup + wipe + demo data).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoDataSeeder::class);
    }
}
