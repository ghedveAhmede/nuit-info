<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Incident;
use App\Models\Log;

/**
 * Formats a log as plain Markdown text that an operator can paste into a ticket,
 * a chat message or an e-mail to the development team.
 */
class DeveloperReport
{
    public static function forLog(array $log, array $recurrence, array $incidents): string
    {
        $lines = [
            "### [LogWatch #{$log['id']}] {$log['message']}",
            '',
            '- Composant : ' . $log['component_name'] . ($log['component_host'] ? " ({$log['component_host']})" : ''),
            '- Environnement : ' . $log['component_environment'],
            '- Gravité : ' . Log::SEVERITIES[$log['severity']],
            '- Code : ' . ($log['error_code'] ?: 'aucun'),
            '- Survenu le : ' . format_datetime($log['occurred_at'], 'd/m/Y H:i:s'),
            '- Occurrences : ' . $recurrence['occurrences']
                . ' (première ' . format_datetime($recurrence['first_seen']) . ', dernière ' . format_datetime($recurrence['last_seen']) . ')',
        ];

        foreach ($incidents as $incident) {
            $lines[] = "- Incident lié : #{$incident['id']} {$incident['title']} (" . Incident::STATUSES[$incident['status']] . ')';
        }

        if ($log['probable_cause']) {
            $lines[] = '';
            $lines[] = 'Cause probable : ' . $log['probable_cause'];
        }
        if ($log['details']) {
            $lines[] = '';
            $lines[] = '```';
            $lines[] = $log['details'];
            $lines[] = '```';
        }

        return implode("\n", $lines);
    }
}
