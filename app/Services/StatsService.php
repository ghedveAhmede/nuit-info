<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Log;

/**
 * Aggregated numbers for the dashboard and the reports page.
 *
 * "Errors" always means logs with severity error or critical.
 * Periods are expressed as [from, to] dates in Y-m-d format.
 */
class StatsService
{
    private static function query(string $sql, array $params = []): array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    private static function periodParams(string $from, string $to): array
    {
        return ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59'];
    }

    /**
     * Facts for the "shift brief" sentence at the top of the dashboard:
     * what happened over the last 24 hours.
     */
    public static function shiftBrief(): array
    {
        $counts = self::query("
            SELECT SUM(severity IN ('error', 'critical')) AS errors,
                   SUM(severity = 'critical') AS critical,
                   SUM(severity IN ('error', 'critical') AND status = 'new') AS untreated
            FROM logs WHERE occurred_at >= NOW() - INTERVAL 24 HOUR
        ")[0];

        $noisiest = self::query("
            SELECT c.id, c.name, COUNT(*) AS total
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.occurred_at >= NOW() - INTERVAL 24 HOUR AND l.severity IN ('error', 'critical')
            GROUP BY c.id, c.name
            ORDER BY total DESC
            LIMIT 1
        ")[0] ?? null;

        $activeIncidents = self::query("
            SELECT COUNT(*) AS total, SUM(assigned_to IS NULL) AS unassigned
            FROM incidents WHERE status IN ('open', 'investigating')
        ")[0];

        return [
            'errors'              => (int) $counts['errors'],
            'critical'            => (int) $counts['critical'],
            'untreated'           => (int) $counts['untreated'],
            'noisiest'            => $noisiest,
            'active_incidents'    => (int) $activeIncidents['total'],
            'unassigned_incidents'=> (int) $activeIncidents['unassigned'],
        ];
    }

    /** Small counters shown next to the navigation links. */
    public static function navigationCounts(): array
    {
        $row = self::query("
            SELECT
                (SELECT COUNT(*) FROM logs WHERE status = 'new' AND severity IN ('error', 'critical')) AS untreated_logs,
                (SELECT COUNT(*) FROM incidents WHERE status IN ('open', 'investigating')) AS active_incidents,
                (SELECT COUNT(*) FROM components WHERE status IN ('down', 'degraded')) AS troubled_components
        ")[0];
        return array_map('intval', $row);
    }

    /** Key figures for the last 7 days compared with the 7 days before. */
    public static function weeklyFigures(): array
    {
        $row = self::query("
            SELECT
                SUM(severity IN ('error', 'critical') AND occurred_at >= NOW() - INTERVAL 7 DAY) AS errors,
                SUM(severity IN ('error', 'critical') AND occurred_at < NOW() - INTERVAL 7 DAY) AS errors_before,
                SUM(severity = 'critical' AND occurred_at >= NOW() - INTERVAL 7 DAY) AS critical,
                SUM(severity = 'critical' AND occurred_at < NOW() - INTERVAL 7 DAY) AS critical_before,
                SUM(severity IN ('error', 'critical') AND status = 'resolved' AND occurred_at >= NOW() - INTERVAL 7 DAY) AS resolved
            FROM logs
            WHERE occurred_at >= NOW() - INTERVAL 14 DAY
        ")[0];

        $mttr = self::query("
            SELECT AVG(TIMESTAMPDIFF(MINUTE, opened_at, resolved_at)) AS minutes
            FROM incidents WHERE resolved_at IS NOT NULL AND resolved_at >= NOW() - INTERVAL 30 DAY
        ")[0]['minutes'];

        return [
            'errors'          => (int) $row['errors'],
            'errors_before'   => (int) $row['errors_before'],
            'critical'        => (int) $row['critical'],
            'critical_before' => (int) $row['critical_before'],
            'resolved'        => (int) $row['resolved'],
            'mttr_minutes'    => $mttr === null ? null : (int) round((float) $mttr),
        ];
    }

    /**
     * Number of logs per day and severity, with every day present (zeros included)
     * so the chart has no gaps. Returns data ready for Chart.js.
     */
    public static function dailySeverity(string $from, string $to, array $severities = ['critical', 'error', 'warning']): array
    {
        $rows = self::query("
            SELECT DATE(occurred_at) AS day, severity, COUNT(*) AS total
            FROM logs
            WHERE occurred_at BETWEEN :from AND :to
            GROUP BY DATE(occurred_at), severity
        ", self::periodParams($from, $to));

        $labels = [];
        $series = array_fill_keys($severities, []);
        $current = new \DateTime($from);
        $last = new \DateTime($to);
        while ($current <= $last) {
            $day = $current->format('Y-m-d');
            $labels[$day] = $current->format('d/m');
            foreach ($severities as $severity) {
                $series[$severity][$day] = 0;
            }
            $current->modify('+1 day');
        }

        foreach ($rows as $row) {
            if (isset($series[$row['severity']][$row['day']])) {
                $series[$row['severity']][$row['day']] = (int) $row['total'];
            }
        }

        $datasets = [];
        foreach ($series as $severity => $values) {
            $datasets[] = ['key' => $severity, 'label' => Log::SEVERITIES[$severity], 'data' => array_values($values)];
        }

        return ['labels' => array_values($labels), 'datasets' => $datasets];
    }

    public static function recentErrors(int $limit = 8): array
    {
        return self::query("
            SELECT l.id, l.severity, l.status, l.message, l.occurred_at, l.error_code, c.name AS component_name, c.id AS component_id
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.severity IN ('error', 'critical')
            ORDER BY l.occurred_at DESC
            LIMIT $limit
        ");
    }

    public static function componentsNeedingAttention(): array
    {
        return self::query("
            SELECT c.id, c.name, c.status, c.type,
                   (SELECT COUNT(*) FROM logs l WHERE l.component_id = c.id
                      AND l.severity IN ('error', 'critical') AND l.occurred_at >= NOW() - INTERVAL 24 HOUR) AS errors_24h
            FROM components c
            WHERE c.status <> 'operational'
            ORDER BY FIELD(c.status, 'down', 'degraded', 'maintenance'), c.name
        ");
    }

    // ------------------------------------------------------------------
    // Reports
    // ------------------------------------------------------------------

    /** Summary numbers of a period. */
    public static function periodSummary(string $from, string $to): array
    {
        $params = self::periodParams($from, $to);
        $logs = self::query("
            SELECT COUNT(*) AS total,
                   SUM(severity IN ('error', 'critical')) AS errors,
                   SUM(severity = 'critical') AS critical,
                   SUM(status = 'resolved') AS resolved,
                   COUNT(DISTINCT component_id) AS components
            FROM logs WHERE occurred_at BETWEEN :from AND :to
        ", $params)[0];

        $incidents = self::query("
            SELECT COUNT(*) AS opened,
                   SUM(resolved_at IS NOT NULL) AS resolved,
                   AVG(TIMESTAMPDIFF(MINUTE, opened_at, resolved_at)) AS mttr
            FROM incidents WHERE opened_at BETWEEN :from AND :to
        ", $params)[0];

        return [
            'logs'               => (int) $logs['total'],
            'errors'             => (int) $logs['errors'],
            'critical'           => (int) $logs['critical'],
            'resolved_logs'      => (int) $logs['resolved'],
            'components'         => (int) $logs['components'],
            'incidents_opened'   => (int) $incidents['opened'],
            'incidents_resolved' => (int) $incidents['resolved'],
            'mttr_minutes'       => $incidents['mttr'] === null ? null : (int) round((float) $incidents['mttr']),
        ];
    }

    /** Errors per component, most affected first. */
    public static function errorsByComponent(string $from, string $to): array
    {
        return self::query("
            SELECT c.id, c.name, c.status,
                   SUM(l.severity = 'critical') AS critical,
                   SUM(l.severity = 'error') AS errors,
                   COUNT(*) AS total
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.occurred_at BETWEEN :from AND :to AND l.severity IN ('error', 'critical')
            GROUP BY c.id, c.name, c.status
            ORDER BY total DESC
        ", self::periodParams($from, $to));
    }

    public static function severityDistribution(string $from, string $to): array
    {
        $rows = self::query("
            SELECT severity, COUNT(*) AS total FROM logs
            WHERE occurred_at BETWEEN :from AND :to
            GROUP BY severity
        ", self::periodParams($from, $to));

        $distribution = array_fill_keys(array_keys(Log::SEVERITIES), 0);
        foreach ($rows as $row) {
            $distribution[$row['severity']] = (int) $row['total'];
        }
        return $distribution;
    }

    /**
     * Errors that happened at least $threshold times in the period, grouped by fingerprint.
     * This is the "recurring errors" analysis: the same problem coming back.
     */
    public static function recurringErrors(string $from, string $to, int $threshold, int $limit = 15): array
    {
        return self::query("
            SELECT l.fingerprint,
                   MAX(l.message) AS message,
                   MAX(l.error_code) AS error_code,
                   MAX(c.name) AS component_name,
                   MAX(l.component_id) AS component_id,
                   MAX(FIELD(l.severity, 'debug', 'info', 'warning', 'error', 'critical')) AS severity_rank,
                   COUNT(*) AS occurrences,
                   MIN(l.occurred_at) AS first_seen,
                   MAX(l.occurred_at) AS last_seen,
                   SUM(l.status <> 'resolved') AS unresolved,
                   (SELECT l2.id FROM logs l2 WHERE l2.fingerprint = l.fingerprint ORDER BY l2.occurred_at DESC LIMIT 1) AS latest_log_id
            FROM logs l JOIN components c ON c.id = l.component_id
            WHERE l.occurred_at BETWEEN :from AND :to AND l.severity IN ('warning', 'error', 'critical')
            GROUP BY l.fingerprint
            HAVING COUNT(*) >= :threshold
            ORDER BY occurrences DESC, last_seen DESC
            LIMIT $limit
        ", self::periodParams($from, $to) + ['threshold' => $threshold]);
    }

    /** Errors per hour of the day (0-23): shows when problems usually happen. */
    public static function errorsByHour(string $from, string $to): array
    {
        $rows = self::query("
            SELECT HOUR(occurred_at) AS hour, COUNT(*) AS total FROM logs
            WHERE occurred_at BETWEEN :from AND :to AND severity IN ('error', 'critical')
            GROUP BY HOUR(occurred_at)
        ", self::periodParams($from, $to));

        $hours = array_fill(0, 24, 0);
        foreach ($rows as $row) {
            $hours[(int) $row['hour']] = (int) $row['total'];
        }
        return $hours;
    }

    /** Mean time to resolve (in minutes) per incident severity. */
    public static function resolutionTimeBySeverity(string $from, string $to): array
    {
        return self::query("
            SELECT severity, COUNT(*) AS incidents,
                   ROUND(AVG(TIMESTAMPDIFF(MINUTE, opened_at, resolved_at))) AS average_minutes,
                   MAX(TIMESTAMPDIFF(MINUTE, opened_at, resolved_at)) AS longest_minutes
            FROM incidents
            WHERE opened_at BETWEEN :from AND :to AND resolved_at IS NOT NULL
            GROUP BY severity
            ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low')
        ", self::periodParams($from, $to));
    }

    public static function incidentsForPeriod(string $from, string $to): array
    {
        return self::query("
            SELECT i.id, i.title, i.severity, i.status, i.opened_at, i.resolved_at, i.root_cause,
                   c.name AS component_name, u.name AS assignee_name,
                   (SELECT COUNT(*) FROM incident_logs il WHERE il.incident_id = i.id) AS log_count
            FROM incidents i
            LEFT JOIN components c ON c.id = i.component_id
            LEFT JOIN users u ON u.id = i.assigned_to
            WHERE i.opened_at BETWEEN :from AND :to
            ORDER BY i.opened_at DESC
        ", self::periodParams($from, $to));
    }
}
