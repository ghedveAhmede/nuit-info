<?php

declare(strict_types=1);

namespace App\Models;

class Incident extends Model
{
    public const SEVERITIES = [
        'critical' => 'Critique',
        'high'     => 'Haute',
        'medium'   => 'Moyenne',
        'low'      => 'Basse',
    ];

    /** Ordered as the normal life cycle of an incident. */
    public const STATUSES = [
        'open'          => 'Ouvert',
        'investigating' => "En cours d'analyse",
        'resolved'      => 'Résolu',
        'closed'        => 'Clos',
    ];

    /** Statuses meaning "someone still has to work on it". */
    public const ACTIVE_STATUSES = ['open', 'investigating'];

    private const LIST_SQL = "
        SELECT i.*, c.name AS component_name, a.name AS assignee_name,
               (SELECT COUNT(*) FROM incident_logs il WHERE il.incident_id = i.id) AS log_count
        FROM incidents i
        LEFT JOIN components c ON c.id = i.component_id
        LEFT JOIN users a ON a.id = i.assigned_to
    ";

    /**
     * $view is "active" (open + investigating), "done" (resolved + closed) or "all".
     * Active incidents are sorted by severity so the most serious come first.
     */
    public static function list(string $view = 'active', ?int $assignedTo = null): array
    {
        $where = [];
        $params = [];
        if ($view === 'active') {
            $where[] = "i.status IN ('open', 'investigating')";
        } elseif ($view === 'done') {
            $where[] = "i.status IN ('resolved', 'closed')";
        }
        if ($assignedTo !== null) {
            $where[] = 'i.assigned_to = :assigned_to';
            $params['assigned_to'] = $assignedTo;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        return self::fetchAll(self::LIST_SQL . "
            $whereSql
            ORDER BY FIELD(i.status, 'open', 'investigating', 'resolved', 'closed'),
                     FIELD(i.severity, 'critical', 'high', 'medium', 'low'),
                     i.opened_at DESC
        ", $params);
    }

    public static function countByView(): array
    {
        $row = self::fetchOne("
            SELECT SUM(status IN ('open', 'investigating')) AS active,
                   SUM(status IN ('resolved', 'closed')) AS done,
                   COUNT(*) AS total
            FROM incidents
        ");
        return array_map('intval', $row);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('
            SELECT i.*, c.name AS component_name, a.name AS assignee_name, r.name AS reporter_name
            FROM incidents i
            LEFT JOIN components c ON c.id = i.component_id
            LEFT JOIN users a ON a.id = i.assigned_to
            LEFT JOIN users r ON r.id = i.reported_by
            WHERE i.id = :id
        ', ['id' => $id]);
    }

    public static function forLog(int $logId): array
    {
        return self::fetchAll('
            SELECT i.id, i.title, i.status, i.severity
            FROM incidents i JOIN incident_logs il ON il.incident_id = i.id
            WHERE il.log_id = :id
            ORDER BY i.opened_at DESC
        ', ['id' => $logId]);
    }

    public static function forComponent(int $componentId, int $limit = 10): array
    {
        return self::fetchAll(self::LIST_SQL . "
            WHERE i.component_id = :id
            ORDER BY i.opened_at DESC
            LIMIT $limit
        ", ['id' => $componentId]);
    }

    /** Active incidents, for the "attach this log to an incident" selector. */
    public static function activeOptions(): array
    {
        return self::fetchAll("
            SELECT id, title FROM incidents
            WHERE status IN ('open', 'investigating')
            ORDER BY opened_at DESC
        ");
    }

    public static function create(array $data): int
    {
        self::execute('
            INSERT INTO incidents (title, description, severity, status, component_id, assigned_to, reported_by, opened_at)
            VALUES (:title, :description, :severity, \'open\', :component_id, :assigned_to, :reported_by, NOW())
        ', $data);
        return self::lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        self::execute('
            UPDATE incidents
            SET title = :title, description = :description, severity = :severity, component_id = :component_id
            WHERE id = :id
        ', $data + ['id' => $id]);
    }

    /** resolved_at is set when the incident leaves the active statuses, cleared if it is reopened. */
    public static function updateStatus(int $id, string $status, ?string $rootCause): void
    {
        $isFinished = in_array($status, ['resolved', 'closed'], true);
        self::execute('
            UPDATE incidents
            SET status = :status,
                root_cause = COALESCE(:root_cause, root_cause),
                resolved_at = CASE WHEN :finished1 = 1 THEN COALESCE(resolved_at, NOW()) ELSE NULL END
            WHERE id = :id
        ', [
            'status'     => $status,
            'root_cause' => $rootCause,
            'finished1'  => $isFinished ? 1 : 0,
            'id'         => $id,
        ]);
    }

    public static function assign(int $id, ?int $userId): void
    {
        self::execute('UPDATE incidents SET assigned_to = :user_id WHERE id = :id', ['user_id' => $userId, 'id' => $id]);
    }

    /** Returns false when the log was already linked. */
    public static function linkLog(int $incidentId, int $logId, int $userId): bool
    {
        return self::execute('
            INSERT IGNORE INTO incident_logs (incident_id, log_id, linked_by) VALUES (:incident_id, :log_id, :user_id)
        ', ['incident_id' => $incidentId, 'log_id' => $logId, 'user_id' => $userId]) > 0;
    }

    public static function unlinkLog(int $incidentId, int $logId): void
    {
        self::execute('DELETE FROM incident_logs WHERE incident_id = :incident_id AND log_id = :log_id', [
            'incident_id' => $incidentId,
            'log_id'      => $logId,
        ]);
    }

    /** "Touch" the incident so updated_at reflects the latest activity. */
    public static function touch(int $id): void
    {
        self::execute('UPDATE incidents SET updated_at = NOW() WHERE id = :id', ['id' => $id]);
    }
}
