<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protection against Cross-Site Request Forgery.
 *
 * Every form that changes data includes a hidden token. The router refuses any
 * POST request whose token does not match the one stored in the session.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if ($token === null) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    /** Hidden input to place inside every <form method="post">. */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function isValid(?string $submittedToken): bool
    {
        $expected = Session::get(self::SESSION_KEY);
        // hash_equals compares in constant time to avoid timing attacks.
        return is_string($submittedToken) && is_string($expected) && hash_equals($expected, $submittedToken);
    }
}
