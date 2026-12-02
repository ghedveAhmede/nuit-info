<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Authentication (who is the user?) and authorization (what may they do?).
 */
class Auth
{
    /**
     * What each role is allowed to do. Read access is open to every logged-in user.
     *
     * - operator:  the sysadmin on shift, records logs and runs incidents.
     * - developer: reads everything and adds technical notes to incidents.
     * - admin:     everything, including managing components and deleting data.
     */
    private const PERMISSIONS = [
        'admin'     => ['logs.write', 'logs.delete', 'incidents.write', 'incidents.comment', 'components.write', 'components.delete'],
        'operator'  => ['logs.write', 'incidents.write', 'incidents.comment', 'components.write'],
        'developer' => ['incidents.comment'],
    ];

    private static ?array $cachedUser = null;

    /** Checks the credentials and opens the session. Returns false when they are wrong. */
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if ($user === null) {
            // Spend the same time as a real check so the response time does not
            // reveal whether the e-mail exists.
            password_hash($password, PASSWORD_DEFAULT);
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }

        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        self::$cachedUser = null;
        return true;
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        Session::destroy();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        $userId = Session::get('user_id');
        if ($userId === null) {
            return null;
        }
        if (self::$cachedUser === null) {
            self::$cachedUser = User::find((int) $userId);
        }
        return self::$cachedUser;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        return in_array($permission, self::PERMISSIONS[$user['role']] ?? [], true);
    }
}
