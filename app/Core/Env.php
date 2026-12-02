<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal .env file reader.
 *
 * Each line looks like KEY=value. Empty lines and lines starting with # are ignored.
 * Real environment variables (set by the server) take priority over the file.
 */
class Env
{
    private static array $values = [];

    public static function load(string $filePath): void
    {
        if (!is_file($filePath)) {
            return;
        }

        foreach (file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            // Remove optional surrounding quotes: DB_PASSWORD="secret"
            self::$values[trim($key)] = trim(trim($value), "\"'");
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $fromServer = getenv($key);
        if ($fromServer !== false) {
            return $fromServer;
        }

        return self::$values[$key] ?? $default;
    }
}
