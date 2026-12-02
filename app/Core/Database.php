<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Gives access to a single shared PDO connection.
 *
 * The connection is created the first time it is needed, so pages that do not
 * touch the database (for example static error pages) never open one.
 */
class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $config = config('database');

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset']
            );

            self::$connection = new PDO($dsn, $config['user'], $config['password'], [
                // Throw exceptions on SQL errors instead of failing silently.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Use real prepared statements: values never get mixed into the SQL text.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Align MySQL's NOW() with PHP's timezone so dates are consistent everywhere.
            $offset = (new \DateTime())->format('P');
            self::$connection->exec("SET time_zone = '{$offset}'");
        }

        return self::$connection;
    }

    /**
     * Runs $work inside a transaction: everything is saved, or nothing is.
     * If a transaction is already open (e.g. in tests), $work simply joins it.
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        if ($pdo->inTransaction()) {
            return $work();
        }

        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    /** Used by tests to inject another connection. */
    public static function setConnection(PDO $connection): void
    {
        self::$connection = $connection;
    }
}
