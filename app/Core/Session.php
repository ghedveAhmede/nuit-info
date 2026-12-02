<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Session handling: secure cookie settings, flash messages and old form input.
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        session_name(config('app.session_name'));
        session_set_cookie_params([
            'lifetime' => 0,          // cookie disappears when the browser closes
            'path'     => '/',
            'secure'   => $isHttps,   // only sent over HTTPS when available
            'httponly' => true,       // not readable from JavaScript (limits XSS impact)
            'samesite' => 'Lax',      // not sent on cross-site POST requests
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Gives the user a new session id (prevents session fixation after login). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    /**
     * Flash messages are stored for exactly one following request.
     * Type is "success" or "error".
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }

    /** Keeps submitted form values and errors so the form can be shown again after a redirect. */
    public static function keepFormState(array $input, array $errors): void
    {
        $_SESSION['_old'] = $input;
        $_SESSION['_errors'] = $errors;
    }

    public static function pullFormState(): array
    {
        $state = [
            'old'    => $_SESSION['_old'] ?? [],
            'errors' => $_SESSION['_errors'] ?? [],
        ];
        unset($_SESSION['_old'], $_SESSION['_errors']);
        return $state;
    }
}
