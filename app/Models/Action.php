<?php

declare(strict_types=1);

namespace App\Models;

/**
 * An entry in an incident's timeline.
 */
class Action extends Model
{
    /** Types a user can choose when adding an entry. */
    public const USER_TYPES = [
        'note'          => 'Note',
        'investigation' => 'Analyse',
        'fix'           => 'Correctif appliqué',
    ];

    /** All types, including the ones recorded automatically by the application. */
    public const TYPES = self::USER_TYPES + [
        'status_change' => 'Changement de statut',
        'assignment'    => 'Assignation',
    ];

    public static function forIncident(int $incidentId): array
    {
        return self::fetchAll('
            SELECT a.*, u.name AS user_name, u.role AS user_role
            FROM actions a LEFT JOIN users u ON u.id = a.user_id
            WHERE a.incident_id = :id
            ORDER BY a.created_at DESC, a.id DESC
        ', ['id' => $incidentId]);
    }

    public static function create(int $incidentId, ?int $userId, string $type, string $description): void
    {
        self::execute('
            INSERT INTO actions (incident_id, user_id, type, description) VALUES (:incident_id, :user_id, :type, :description)
        ', [
            'incident_id' => $incidentId,
            'user_id'     => $userId,
            'type'        => $type,
            'description' => $description,
        ]);
    }
}
