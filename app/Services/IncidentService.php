<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Action;
use App\Models\Incident;
use App\Models\Log;
use App\Models\User;

/**
 * Business rules of the incident workflow.
 *
 * Kept outside the controller because several things must happen together:
 * every important change is written to the incident timeline (actions table),
 * and resolving an incident also resolves the logs attached to it.
 */
class IncidentService
{
    /** Creates the incident, links the optional originating log and records who opened it. */
    public static function open(array $data, ?int $fromLogId, int $userId): int
    {
        return Database::transaction(function () use ($data, $fromLogId, $userId) {
            $incidentId = Incident::create($data + ['reported_by' => $userId]);

            if ($fromLogId !== null) {
                Incident::linkLog($incidentId, $fromLogId, $userId);
                Log::updateStatus($fromLogId, 'acknowledged');
            }
            if ($data['assigned_to'] !== null) {
                $assignee = User::find($data['assigned_to']);
                Action::create($incidentId, $userId, 'assignment', 'Incident assigné à ' . $assignee['name']);
            }

            return $incidentId;
        });
    }

    public static function changeStatus(array $incident, string $newStatus, ?string $rootCause, int $userId): void
    {
        Database::transaction(function () use ($incident, $newStatus, $rootCause, $userId) {
            Incident::updateStatus((int) $incident['id'], $newStatus, $rootCause);

            $description = sprintf(
                'Statut changé : %s → %s',
                Incident::STATUSES[$incident['status']],
                Incident::STATUSES[$newStatus]
            );
            if ($rootCause !== null) {
                $description .= "\nCause identifiée : " . $rootCause;
            }
            Action::create((int) $incident['id'], $userId, 'status_change', $description);

            if (in_array($newStatus, ['resolved', 'closed'], true)) {
                Log::resolveForIncident((int) $incident['id']);
            }
        });
    }

    public static function assign(array $incident, ?int $assigneeId, int $userId): void
    {
        Incident::assign((int) $incident['id'], $assigneeId);

        $description = $assigneeId === null
            ? "L'incident n'est plus assigné"
            : 'Incident assigné à ' . User::find($assigneeId)['name'];
        Action::create((int) $incident['id'], $userId, 'assignment', $description);
    }

    public static function addAction(int $incidentId, string $type, string $description, int $userId): void
    {
        Action::create($incidentId, $userId, $type, $description);
        Incident::touch($incidentId);
    }

    /** Attaching a log means somebody is handling it: mark it acknowledged if it was new. */
    public static function attachLog(int $incidentId, array $log, int $userId): bool
    {
        $linked = Incident::linkLog($incidentId, (int) $log['id'], $userId);
        if ($linked && $log['status'] === 'new') {
            Log::updateStatus((int) $log['id'], 'acknowledged');
        }
        return $linked;
    }
}
