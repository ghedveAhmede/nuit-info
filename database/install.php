<?php

declare(strict_types=1);

/**
 * Creates the database and loads the schema and the sample data.
 *
 * Usage (from the project root):
 *   php database/install.php            schema + sample data
 *   php database/install.php --no-seed  schema only (empty tables)
 *
 * WARNING: existing LogWatch tables are dropped and recreated.
 */

if (PHP_SAPI !== 'cli') {
    exit("This script must be run from the command line.\n");
}

require dirname(__DIR__) . '/bootstrap.php';

$config = config('database');
$withSampleData = !in_array('--no-seed', $argv, true);

// The database is validated before being used inside SQL (it cannot be a bound parameter).
if (!preg_match('/^[A-Za-z0-9_]+$/', $config['name'])) {
    exit("DB_NAME may only contain letters, digits and underscores.\n");
}

try {
    // Connect to the server without selecting a database, so we can create it.
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['host'], $config['port']),
        $config['user'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$config['name']}`");
    $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");

    $files = [__DIR__ . '/schema.sql'];
    if ($withSampleData) {
        $files[] = __DIR__ . '/seed.sql';
    }

    foreach ($files as $file) {
        echo 'Running ' . basename($file) . "...\n";
        $pdo->exec(file_get_contents($file));
    }

    echo "Done. Database \"{$config['name']}\" is ready.\n";
    if ($withSampleData) {
        echo "Log in with admin@logwatch.local / LogWatch2026!\n";
    }
} catch (PDOException $exception) {
    echo "Installation failed: " . $exception->getMessage() . "\n";
    echo "Check that MySQL is running and that the DB_* values in .env are correct.\n";
    exit(1);
}
