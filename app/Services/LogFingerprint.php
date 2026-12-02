<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds the "fingerprint" used to recognise recurring errors.
 *
 * Two logs are considered the same error when they come from the same component
 * and their messages are identical once numbers are ignored. For example:
 *   "Timeout after 30000 ms calling bank-gateway (attempt 2)"
 *   "Timeout after 31000 ms calling bank-gateway (attempt 3)"
 * share the fingerprint of "timeout after # ms calling bank-gateway (attempt #)".
 *
 * The same formula is used in database/seed.sql (SHA1 + REGEXP_REPLACE), so keep both in sync.
 */
class LogFingerprint
{
    public static function normalize(string $message): string
    {
        $withoutNumbers = preg_replace('/[0-9]+/', '#', trim($message));
        return mb_strtolower($withoutNumbers);
    }

    public static function make(int $componentId, string $message): string
    {
        return sha1($componentId . '|' . self::normalize($message));
    }
}
