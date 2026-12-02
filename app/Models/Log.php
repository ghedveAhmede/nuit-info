<?php

declare(strict_types=1);

namespace App\Models;

class Log extends Model
{
    /** Ordered from most to least serious. */
    public const SEVERITIES = [
        'critical' => 'Critique',
        'error'    => 'Erreur',
        'warning'  => 'Avertissement',
        'info'     => 'Info',
        'debug'    => 'Debug',
    ];

    public const STATUSES = [
        'new'          => 'Nouveau',
        'acknowledged' => 'Pris en compte',
        'resolved'     => 'Résolu',
    ];

    /** Columns shared by list queries. */
    private const LIST_COLUMNS = '
        l.id, l.severity, l.status, l.message, l.error_code, l.occurred_at, l.fingerprint,
        l.component_id, c.name AS component_name
    ';

    /**
     * Translates the search form into a WHERE clause and its parameters.
     * Shared by the paginated list and the CSV export so both always match.
     *
     * Supported filters: q, severity, status, component_id, from, to, fingerprint.
     */
    public static function buildFilters(array $filters): array
    {
        $where = [];
        $params = [];

        if (($filters['q'] ?? '') !== '') {
            $where[] = '(l.message LIKE :q1 OR l.error_code LIKE :q2 OR l.details LIKE :q3)';
            $search = '%' . $filters['q'] . '%';
            $params += ['q1' => $search, 'q2' => $search, 'q3' => $search];
        }
        if (isset(self::SEVERITIES[$filters['severity'] ?? ''])) {
            $where[] = 'l.severity = :severity';
            $params['severity'] = $filters['severity'];
        }
        if (isset(self::STATUSES[$filters['status'] ?? ''])) {
            $where[] = 'l.status = :status';
            $params['status'] = $filters['status'];
        }
        if ((int) ($filters['component_id'] ?? 0) > 0) {
            $where[] = 'l.component_id = :component_id';
            $params['component_id'] = (int) $filters['component_id'];
        }
        if (self::isDate($filters['from'] ?? '')) {
            $where[] = 'l.occurred_at >= :from';
            $params['from'] = $filters['from'] . ' 00:00:00';
        }
        if (self::isDate($filters['to'] ?? '')) {
            $where[] = 'l.occurred_at <= :to';
            $params['to'] = $filters['to'] . ' 23:59:59';
        }
        if (preg_match('/^[a-f0-9]{40}$/', $filters['fingerprint'] ?? '')) {
            $where[] = 'l.fingerprint = :fingerprint';
            $params['fingerprint'] = $filters['fingerprint'];
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    /** One page of logs matching the filters, newest first. */
    public static function search(array $filters, int $page, int $perPage): array
    {
        [$whereSql, $params] = self::buildFilters($filters);

        $total = (int) self::fetchValue(
            "SELECT COUNT(*) FROM logs l $whereSql",
            $params
        );

        $offset = max(0, ($page - 1) * $perPage);
        $rows = self::fetchAll("
            SELECT " . self::LIST_COLUMNS . "
            FROM logs l JOIN components c ON c.id = l.component_id
            $whereSql
            ORDER BY l.occurred_at DESC, l.id DESC
            LIMIT $perPage OFFSET $offset
        ", $params);

        return ['rows' => $rows, 'total' => $total];
    }

    /** All matching logs with full details, for the CSV export. */
    public static function export(array $filters): array
    {
        [$whereSql, $params] = self::buildFilters($filters);
        return self::fetchAll("
            SELECT l.id, l.occurred_at, l.severity, l.status, c.name AS component_name,
                   l.error_code, l.message, l.probable_cause, l.details
            FROM logs l JOIN components c ON c.id = l.component_id
            $whereSql
            ORDER BY l.occurred_at DESC
        ", $params);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('
            SELECT l.*, c.name AS component_name, c.host AS component_host, c.status AS component_status,
                   c.environment AS component_environment, u.name AS creator_name
            FROM logs l
            JOIN components c ON c.id = l.component_id
            LEFT JOIN users u ON u.id = l.created_by
            WHERE l.id = :id
        ', ['id' => $id]);
    }

    public static function exists(int $id): bool
    {
        return (bool) self::fetchValue('SELECT COUNT(*) FROM logs WHERE id = :id', ['id' => $id]);
    }

    public static function create(array $data): int
    {
        self::execute('
            INSERT INTO logs (component_id, severity, status, message, error_code, details,
                              probable_cause, fingerprint, occurred_at, created_by)
            VALUES (:component_id, :severity, \'new\', :message, :error_code, :details,
                    :probable_cause, :fingerprint, :occurred_at, :created_by)
        ', $data);
        return self::lastInsertId();
    }

    public static function updateStatus(int $id, string $status): void
    {
        self::execute('UPDATE logs SET status = :status WHERE id = :id', ['status' => $status, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        self::execute('DELETE FROM logs WHERE id = :id', ['id' => $id]);
    }

    /** How often this error happened, first and last time. */
    public static function recurrence(string $fingerprint): array
    {
        return self::fetchOne('
            SELECT COUNT(*) AS occurrences, MIN(occurred_at) AS first_seen, MAX(occurred_at) AS last_seen
            FROM logs WHERE fingerprint = :fingerprint
        ', ['fingerprint' => $fingerprint]);
    }

    /** Other occurrences of the same error (same fingerprint). */
    public static function similar(string $fingerprint, int $exceptId, int $limit = 8): array
    {
        return self::fetchAll("
            SELECT " . self::LIST_COLUMNS . "
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.fingerprint = :fingerprint AND l.id <> :id
            ORDER BY l.occurred_at DESC
            LIMIT $limit
        ", ['fingerprint' => $fingerprint, 'id' => $exceptId]);
    }

    public static function forComponent(int $componentId, int $limit = 15): array
    {
        return self::fetchAll("
            SELECT " . self::LIST_COLUMNS . "
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.component_id = :id
            ORDER BY l.occurred_at DESC
            LIMIT $limit
        ", ['id' => $componentId]);
    }

    public static function forIncident(int $incidentId): array
    {
        return self::fetchAll("
            SELECT " . self::LIST_COLUMNS . "
            FROM logs l
            JOIN components c ON c.id = l.component_id
            JOIN incident_logs il ON il.log_id = l.id
            WHERE il.incident_id = :id
            ORDER BY l.occurred_at DESC
        ", ['id' => $incidentId]);
    }

    /** Unresolved logs that are not yet attached to this incident, to suggest links. */
    public static function linkCandidates(int $incidentId, ?int $componentId, int $limit = 20): array
    {
        $componentFilter = $componentId ? 'AND l.component_id = :component_id' : '';
        $params = ['incident_id' => $incidentId];
        if ($componentId) {
            $params['component_id'] = $componentId;
        }

        return self::fetchAll("
            SELECT " . self::LIST_COLUMNS . "
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.status <> 'resolved' AND l.severity IN ('warning', 'error', 'critical')
              $componentFilter
              AND l.id NOT IN (SELECT log_id FROM incident_logs WHERE incident_id = :incident_id)
            ORDER BY l.occurred_at DESC
            LIMIT $limit
        ", $params);
    }

    /** When an incident is resolved, its logs are resolved too. */
    public static function resolveForIncident(int $incidentId): void
    {
        self::execute("
            UPDATE logs SET status = 'resolved'
            WHERE id IN (SELECT log_id FROM incident_logs WHERE incident_id = :id)
        ", ['id' => $incidentId]);
    }

    private static function isDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false;
    }
}
