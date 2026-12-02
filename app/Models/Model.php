<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Base class for models. A model groups the SQL queries of one table.
 *
 * Methods are static to keep calls short and readable: Log::find(12).
 * Every query uses prepared statements with named parameters.
 */
abstract class Model
{
    protected static function db(): PDO
    {
        return Database::connection();
    }

    /** Runs a query and returns all rows. */
    protected static function fetchAll(string $sql, array $params = []): array
    {
        $statement = self::db()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    /** Runs a query and returns the first row, or null. */
    protected static function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = self::db()->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** Runs a query and returns the first column of the first row. */
    protected static function fetchValue(string $sql, array $params = []): mixed
    {
        $statement = self::db()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchColumn();
    }

    /** Runs an INSERT/UPDATE/DELETE and returns the number of affected rows. */
    protected static function execute(string $sql, array $params = []): int
    {
        $statement = self::db()->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }

    protected static function lastInsertId(): int
    {
        return (int) self::db()->lastInsertId();
    }
}
