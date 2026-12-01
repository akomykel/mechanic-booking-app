<?php

namespace App\Console\Commands;

use App\Support\DefaultAccounts;
use Illuminate\Console\Command;

class ResetDefaultAccounts extends Command
{
    protected $signature = 'accounts:reset {--permissions : Also restore the default access of the 4 built-in user types}';

    protected $description = 'Put the default test accounts back to their original details and password ("password")';

    public function handle(): int
    {
        $stats = DefaultAccounts::seed(true, (bool) $this->option('permissions'));

        $this->info("Done: {$stats['created']} created, {$stats['restored']} restored, {$stats['reset']} reset.");

        $this->table(
            ['Email', 'Password', 'User type'],
            collect(DefaultAccounts::accounts())->map(fn ($a) => [$a['email'], DefaultAccounts::PASSWORD, $a['type']])->all()
        );

        return self::SUCCESS;
    }
}
