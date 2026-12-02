<?php

/**
 * General application settings.
 * Values come from the .env file so that each developer can have a local setup.
 */

use App\Core\Env;

return [
    'name'     => Env::get('APP_NAME', 'LogWatch'),
    'env'      => Env::get('APP_ENV', 'production'),
    'debug'    => Env::get('APP_DEBUG', 'false') === 'true',
    'timezone' => Env::get('APP_TIMEZONE', 'Europe/Paris'),

    'session_name' => Env::get('SESSION_NAME', 'logwatch_session'),

    // Number of rows shown per page in tables.
    'per_page' => 25,

    // A log is considered "recurring" when the same fingerprint appears at least this many times.
    'recurring_threshold' => 3,
];
