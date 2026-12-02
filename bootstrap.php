<?php

declare(strict_types=1);

/**
 * Prepares the application: class autoloading, configuration, timezone, error handling.
 * Loaded by public/index.php, by the database installer and by the tests.
 */

define('BASE_PATH', __DIR__);

// Classes in the App\ namespace live in app/: App\Models\Log => app/Models/Log.php
spl_autoload_register(function (string $className): void {
    $prefix = 'App\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }
    $relativePath = str_replace('\\', '/', substr($className, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relativePath . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');

date_default_timezone_set(config('app.timezone'));
mb_internal_encoding('UTF-8');

// Never print PHP errors directly to visitors; they are handled in public/index.php.
ini_set('display_errors', config('app.debug') ? '1' : '0');
error_reporting(E_ALL);

/** Writes an unexpected error to storage/logs/app.log (never shown to visitors). */
function log_exception(Throwable $exception): void
{
    $line = sprintf(
        "[%s] %s: %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );
    @file_put_contents(BASE_PATH . '/storage/logs/app.log', $line, FILE_APPEND);
}
