<?php

declare(strict_types=1);

namespace App\Models;

class Component extends Model
{
    public const TYPES = [
        'server'      => 'Serveur',
        'database'    => 'Base de données',
        'service'     => 'Service',
        'network'     => 'Réseau',
        'application' => 'Application',
        'storage'     => 'Stockage',
    ];

    public const ENVIRONMENTS = [
        'production'  => 'Production',
        'staging'     => 'Recette',
        'development' => 'Développement',
    ];

    public const STATUSES = [
        'operational' => 'Opérationnel',
        'degraded'    => 'Dégradé',
        'down'        => 'Hors service',
        'maintenance' => 'Maintenance',
    ];

    /**
     * All components with their activity: errors in the last 7 days,
     * date of the last log and number of unresolved incidents.
     */
    public static function allWithActivity(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $where[] = 'c.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['type']) && isset(self::TYPES[$filters['type']])) {
            $where[] = 'c.type = :type';
            $params['type'] = $filters['type'];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Problems first (down, degraded...), then alphabetical.
        return self::fetchAll("
            SELECT c.*, u.name AS owner_name,
                   (SELECT COUNT(*) FROM logs l
                     WHERE l.component_id = c.id AND l.severity IN ('error', 'critical')
                       AND l.occurred_at >= NOW() - INTERVAL 7 DAY) AS errors_7d,
                   (SELECT MAX(l.occurred_at) FROM logs l WHERE l.component_id = c.id) AS last_log_at,
                   (SELECT COUNT(*) FROM incidents i
                     WHERE i.component_id = c.id AND i.status IN ('open', 'investigating')) AS open_incidents
            FROM components c
            LEFT JOIN users u ON u.id = c.owner_id
            $whereSql
            ORDER BY FIELD(c.status, 'down', 'degraded', 'maintenance', 'operational'), c.name
        ", $params);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne('
            SELECT c.*, u.name AS owner_name
            FROM components c LEFT JOIN users u ON u.id = c.owner_id
            WHERE c.id = :id
        ', ['id' => $id]);
    }

    /** id => name list for <select> fields. */
    public static function options(): array
    {
        $options = [];
        foreach (self::fetchAll('SELECT id, name FROM components ORDER BY name') as $row) {
            $options[(int) $row['id']] = $row['name'];
        }
        return $options;
    }

    public static function exists(int $id): bool
    {
        return (bool) self::fetchValue('SELECT COUNT(*) FROM components WHERE id = :id', ['id' => $id]);
    }

    public static function nameIsTaken(string $name, ?int $exceptId = null): bool
    {
        return (bool) self::fetchValue(
            'SELECT COUNT(*) FROM components WHERE name = :name AND id <> :id',
            ['name' => $name, 'id' => $exceptId ?? 0]
        );
    }

    public static function create(array $data): int
    {
        self::execute('
            INSERT INTO components (name, type, environment, status, host, description, owner_id)
            VALUES (:name, :type, :environment, :status, :host, :description, :owner_id)
        ', $data);
        return self::lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        self::execute('
            UPDATE components
            SET name = :name, type = :type, environment = :environment, status = :status,
                host = :host, description = :description, owner_id = :owner_id
            WHERE id = :id
        ', $data + ['id' => $id]);
    }

    public static function updateStatus(int $id, string $status): void
    {
        self::execute('UPDATE components SET status = :status WHERE id = :id', ['status' => $status, 'id' => $id]);
    }

    public static function countLogs(int $id): int
    {
        return (int) self::fetchValue('SELECT COUNT(*) FROM logs WHERE component_id = :id', ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        self::execute('DELETE FROM components WHERE id = :id', ['id' => $id]);
    }

    /** Error count per day for the last N days, used by the small chart on the component page. */
    public static function dailyErrors(int $id, int $days = 14): array
    {
        return self::fetchAll("
            SELECT DATE(occurred_at) AS day, COUNT(*) AS total
            FROM logs
            WHERE component_id = :id AND severity IN ('error', 'critical')
              AND occurred_at >= CURDATE() - INTERVAL :days DAY
            GROUP BY DATE(occurred_at)
        ", ['id' => $id, 'days' => $days - 1]);
    }
}
