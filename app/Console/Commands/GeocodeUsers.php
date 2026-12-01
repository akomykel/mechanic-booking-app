<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Geocoder;
use Illuminate\Console\Command;

class GeocodeUsers extends Command
{
    protected $signature = 'users:geocode {--force : Also redo users who already have coordinates}';

    protected $description = 'Look up map coordinates for users from their address (needs internet)';

    public function handle(): int
    {
        $query = User::query();

        if (!$this->option('force')) {
            $query->where(fn ($q) => $q->whereNull('latitude')->orWhereNull('longitude'));
        }

        $users = $query->get();
        $this->info("Looking up {$users->count()} user(s)...");

        $done = 0;

        foreach ($users as $user) {
            $ok = Geocoder::fillUser($user, (bool) $this->option('force'));
            $done += $ok ? 1 : 0;
            $this->line(($ok ? '  found     ' : '  not found ') . $user->email . ' - ' . $user->address);

            if (!\App\Support\Maps::isGoogle()) {
                sleep(1);   // be polite to the free OpenStreetMap service
            }
        }

        $this->info("Done: {$done} of {$users->count()} located.");

        return self::SUCCESS;
    }
}
