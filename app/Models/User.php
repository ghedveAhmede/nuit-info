<?php

declare(strict_types=1);

namespace App\Models;

class User extends Model
{
    public const ROLES = [
        'admin'     => 'Administrateur',
        'operator'  => 'Opérateur',
        'developer' => 'Développeur',
    ];

    public static function find(int $id): ?array
    {
        return self::fetchOne('SELECT id, name, email, role FROM users WHERE id = :id', ['id' => $id]);
    }

    /** Includes password_hash: only used for login. */
    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne('SELECT * FROM users WHERE email = :email', ['email' => $email]);
    }

    /** Users who can be assigned to an incident. */
    public static function all(): array
    {
        return self::fetchAll('SELECT id, name, role FROM users ORDER BY name');
    }

    public static function exists(int $id): bool
    {
        return (bool) self::fetchValue('SELECT COUNT(*) FROM users WHERE id = :id', ['id' => $id]);
    }

    /** "Camille Laurent" => "CL", used for the small avatar in the sidebar. */
    public static function initials(string $name): string
    {
        $initials = '';
        foreach (array_slice(explode(' ', trim($name)), 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $initials;
    }
}
