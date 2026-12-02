<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Component;
use App\Models\Incident;
use App\Models\Log;
use App\Services\CsvExporter;
use App\Services\DeveloperReport;
use App\Services\IncidentService;
use App\Services\LogFingerprint;

class LogController extends Controller
{
    /** Filters accepted in the URL of the list page. */
    private const FILTER_KEYS = ['q', 'severity', 'status', 'component_id', 'from', 'to', 'fingerprint'];

    private function filtersFromQuery(): array
    {
        $filters = [];
        foreach (self::FILTER_KEYS as $key) {
            $filters[$key] = trim((string) ($_GET[$key] ?? ''));
        }
        return $filters;
    }

    public function index(): void
    {
        $filters = $this->filtersFromQuery();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = config('app.per_page');

        $result = Log::search($filters, $page, $perPage);

        $this->render('logs/index', [
            'pageTitle'  => 'Journaux',
            'filters'    => $filters,
            'logs'       => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'perPage'    => $perPage,
            'components' => Component::options(),
        ]);
    }

    public function export(): void
    {
        $rows = Log::export($this->filtersFromQuery());
        foreach ($rows as &$row) {
            $row['severity'] = Log::SEVERITIES[$row['severity']];
            $row['status'] = Log::STATUSES[$row['status']];
        }
        unset($row);

        CsvExporter::download('logwatch-journaux-' . date('Y-m-d') . '.csv', [
            'id'             => 'ID',
            'occurred_at'    => 'Date',
            'severity'       => 'Gravité',
            'status'         => 'Statut',
            'component_name' => 'Composant',
            'error_code'     => 'Code',
            'message'        => 'Message',
            'probable_cause' => 'Cause probable',
            'details'        => 'Détails',
        ], $rows);
    }

    public function create(): void
    {
        $this->authorize('logs.write');
        $this->render('logs/create', [
            'pageTitle'  => 'Enregistrer une erreur',
            'components' => Component::options(),
            'preselectedComponent' => (int) ($_GET['component_id'] ?? 0),
        ]);
    }

    public function store(): void
    {
        $this->authorize('logs.write');

        $validator = new Validator($_POST);
        $validator
            ->required('component_id', 'Le composant')->integer('component_id', 'Le composant')
            ->required('severity', 'La gravité')->in('severity', array_keys(Log::SEVERITIES), 'La gravité')
            ->required('message', 'Le message')->maxLength('message', 500, 'Le message')
            ->maxLength('error_code', 60, 'Le code d\'erreur')
            ->maxLength('details', 20000, 'Les détails')
            ->maxLength('probable_cause', 2000, 'La cause probable')
            ->dateTime('occurred_at', 'La date');

        $componentId = (int) $validator->value('component_id');
        if ($componentId > 0 && !Component::exists($componentId)) {
            $validator->addError('component_id', 'Ce composant n\'existe pas.');
        }
        if ($validator->fails()) {
            $this->backWithErrors('/logs/create', $validator);
        }

        $message = $validator->value('message');
        $occurredAt = $validator->value('occurred_at');

        $logId = Log::create([
            'component_id'   => $componentId,
            'severity'       => $validator->value('severity'),
            'message'        => $message,
            'error_code'     => $validator->value('error_code') ?: null,
            'details'        => $validator->value('details') ?: null,
            'probable_cause' => $validator->value('probable_cause') ?: null,
            'fingerprint'    => LogFingerprint::make($componentId, $message),
            'occurred_at'    => $occurredAt !== '' ? Validator::parseDateTime($occurredAt) : date('Y-m-d H:i:s'),
            'created_by'     => Auth::id(),
        ]);

        Session::flash('success', "Erreur #$logId enregistrée.");
        redirect("/logs/$logId");
    }

    public function show(int $id): void
    {
        $log = $this->findOrFail(Log::find($id));
        $recurrence = Log::recurrence($log['fingerprint']);
        $incidents = Incident::forLog($id);

        $this->render('logs/show', [
            'pageTitle'       => "Journal #$id",
            'log'             => $log,
            'recurrence'      => $recurrence,
            'similarLogs'     => Log::similar($log['fingerprint'], $id),
            'incidents'       => $incidents,
            'activeIncidents' => Incident::activeOptions(),
            'developerReport' => DeveloperReport::forLog($log, $recurrence, $incidents),
        ]);
    }

    public function updateStatus(int $id): void
    {
        $this->authorize('logs.write');
        $this->findOrFail(Log::find($id));

        $status = (string) ($_POST['status'] ?? '');
        if (!isset(Log::STATUSES[$status])) {
            abort(422, 'Statut inconnu.');
        }

        Log::updateStatus($id, $status);
        Session::flash('success', 'Statut mis à jour : ' . Log::STATUSES[$status] . '.');
        redirect("/logs/$id");
    }

    public function attachToIncident(int $id): void
    {
        $this->authorize('incidents.write');
        $log = $this->findOrFail(Log::find($id));
        $incident = $this->findOrFail(Incident::find((int) ($_POST['incident_id'] ?? 0)));

        $linked = IncidentService::attachLog((int) $incident['id'], $log, Auth::id());
        Session::flash(
            $linked ? 'success' : 'error',
            $linked ? "Journal rattaché à l'incident #{$incident['id']}." : "Ce journal est déjà rattaché à cet incident."
        );
        redirect("/logs/$id");
    }

    public function destroy(int $id): void
    {
        $this->authorize('logs.delete');
        $this->findOrFail(Log::find($id));

        Log::delete($id);
        Session::flash('success', "Journal #$id supprimé.");
        redirect('/logs');
    }
}
