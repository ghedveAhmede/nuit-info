<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Incident;
use App\Models\Log;
use App\Services\CsvExporter;
use App\Services\StatsService;

class ReportController extends Controller
{
    /** Available quick periods, in days. */
    private const PRESETS = [1 => '24 h', 7 => '7 jours', 14 => '14 jours', 30 => '30 jours'];

    /**
     * Reads ?from=&to= (or ?days=) and returns a valid [from, to] pair.
     * Defaults to the last 14 days.
     */
    private function period(): array
    {
        $isDate = fn ($value) => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value);

        if ($isDate($_GET['from'] ?? null) && $isDate($_GET['to'] ?? null) && $_GET['from'] <= $_GET['to']) {
            return [$_GET['from'], $_GET['to']];
        }

        $days = (int) ($_GET['days'] ?? 14);
        $days = isset(self::PRESETS[$days]) ? $days : 14;
        return [date('Y-m-d', strtotime('-' . ($days - 1) . ' days')), date('Y-m-d')];
    }

    public function index(): void
    {
        [$from, $to] = $this->period();

        $this->render('reports/index', [
            'pageTitle'   => 'Analyse et rapports',
            'from'        => $from,
            'to'          => $to,
            'presets'     => self::PRESETS,
            'summary'     => StatsService::periodSummary($from, $to),
            'byComponent' => StatsService::errorsByComponent($from, $to),
            'severities'  => StatsService::severityDistribution($from, $to),
            'daily'       => StatsService::dailySeverity($from, $to, ['critical', 'error', 'warning', 'info']),
            'byHour'      => StatsService::errorsByHour($from, $to),
            'recurring'   => StatsService::recurringErrors($from, $to, config('app.recurring_threshold')),
            'resolution'  => StatsService::resolutionTimeBySeverity($from, $to),
            'incidents'   => StatsService::incidentsForPeriod($from, $to),
        ]);
    }

    public function exportLogs(): void
    {
        [$from, $to] = $this->period();
        $rows = Log::export(['from' => $from, 'to' => $to]);
        foreach ($rows as &$row) {
            $row['severity'] = Log::SEVERITIES[$row['severity']];
            $row['status'] = Log::STATUSES[$row['status']];
        }
        unset($row);

        CsvExporter::download("logwatch-journaux-$from-au-$to.csv", [
            'id'             => 'ID',
            'occurred_at'    => 'Date',
            'severity'       => 'Gravité',
            'status'         => 'Statut',
            'component_name' => 'Composant',
            'error_code'     => 'Code',
            'message'        => 'Message',
            'probable_cause' => 'Cause probable',
        ], $rows);
    }

    public function exportIncidents(): void
    {
        [$from, $to] = $this->period();
        $rows = StatsService::incidentsForPeriod($from, $to);
        foreach ($rows as &$row) {
            $row['severity'] = Incident::SEVERITIES[$row['severity']];
            $row['status'] = Incident::STATUSES[$row['status']];
        }
        unset($row);

        CsvExporter::download("logwatch-incidents-$from-au-$to.csv", [
            'id'             => 'ID',
            'title'          => 'Titre',
            'severity'       => 'Gravité',
            'status'         => 'Statut',
            'component_name' => 'Composant',
            'assignee_name'  => 'Responsable',
            'opened_at'      => 'Ouvert le',
            'resolved_at'    => 'Résolu le',
            'log_count'      => 'Journaux liés',
            'root_cause'     => 'Cause',
        ], $rows);
    }
}
