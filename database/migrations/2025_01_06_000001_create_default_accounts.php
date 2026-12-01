<?php

use App\Support\DefaultAccounts;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Creates the built-in user types and the default test accounts (see the README).
     * Because it is a migration it runs after EVERY `php artisan migrate`, `migrate:fresh` and `migrate:refresh`,
     * so the accounts are back even after the database was wiped - no `--seed` needed.
     * It only creates what is missing; it never overwrites accounts that already exist.
     * Turn it off for a live system with SEED_DEFAULT_ACCOUNTS=false in .env.
     */
    public function up(): void
    {
        if (config('mechanic.seed_default_accounts', true)) {
            DefaultAccounts::seed();
        }
    }

    public function down(): void
    {
        // nothing to undo: the tables are dropped by the earlier migrations
    }
};
