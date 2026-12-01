<?php

return [

    // Shown in front of every amount (fees, night surcharge).
    'currency' => env('CURRENCY_SYMBOL', '₱'),

    // "Graveyard" hours. Jobs that touch this period get a 🌙 label and the mechanic is
    // reminded he/she may add a night surcharge. (From 22:00 to 05:00 the next morning by default.)
    'graveyard_from' => env('GRAVEYARD_FROM', '22:00'),
    'graveyard_to' => env('GRAVEYARD_TO', '05:00'),

    // Every `php artisan migrate` (including migrate:fresh / migrate:refresh) re-creates the default test accounts
    // that are missing. Set SEED_DEFAULT_ACCOUNTS=false in .env for a live system.
    'seed_default_accounts' => filter_var(env('SEED_DEFAULT_ACCOUNTS', true), FILTER_VALIDATE_BOOLEAN),
];
