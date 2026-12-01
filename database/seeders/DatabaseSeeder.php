<?php

namespace Database\Seeders;

use App\Support\DefaultAccounts;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan db:seed` (or migrate --seed) - makes sure the default user types and test accounts exist.
     * The same thing already happens automatically during every migration; this is only a manual shortcut.
     * To put the default accounts back to their original passwords/details use: php artisan accounts:reset
     */
    public function run(): void
    {
        $stats = DefaultAccounts::seed();

        $this->command?->info("Default accounts ready ({$stats['created']} created, {$stats['restored']} restored).");
    }
}
