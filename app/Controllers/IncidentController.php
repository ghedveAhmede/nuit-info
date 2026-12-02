<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Action;
use App\Models\Component;
use App\Models\Incident;
use App\Models\Log;
use App\Models\User;
use App\Services\IncidentService;

class IncidentController extends Controller
{
    public function index(): void
    {
        $view = in_array($_GET['view'] ?? '', ['active', 'done', 'all'], true) ? $_GET['view'] : 'active';
        $onlyMine = ($_GET['mine'] ?? '') === '1';

        $this->render('incidents/index', [
            'pageTitle' => 'Incidents',
            'view'      => $view,
            'onlyMine'  => $onlyMine,
            'incidents' => Incident::list($view, $onlyMine ? Auth::id() : null),
            'counts'    => Incident::countByView(),
        ]);
    }

    /** ?log=ID pre-fills the form from a log ("open an incident from this error"). */
    public function create(): void
    {
        $this->authorize('incidents.write');

        $sourceLog = isset($_GET['log']) ? Log::find((int) $_GET['log']) : null;

        $this->render('incidents/form', [
            'pageTitle'  => 'Ouvrir un incident',
            'incident'   => null,
            'sourceLog'  => $sourceLog,
            'components' => Component::options(),
            'users'      => User::all(),
        ]);
    }

    public function store(): void
    {
        $this->authorize('incidents.write');

        $validator = $this->validate(true);
        $sourceLogId = (int) ($_POST['source_log_id'] ?? 0);
        if ($sourceLogId > 0 && !Log::exists($sourceLogId)) {
            $validator->addError('title', "Le journal d'origine n'existe plus.");
        }
        if ($validator->fails()) {
            $this->backWithErrors('/incidents/create' . ($sourceLogId ? "?log=$sourceLogId" : ''), $validator);
        }

        $incidentId = IncidentService::open(
            $this->dataFrom($validator) + ['assigned_to' => (int) $validator->value('assigned_to') ?: null],
            $sourceLogId ?: null,
            Auth::id()
        );

        Session::flash('success', "Incident #$incidentId ouvert.");
        redirect("/incidents/$incidentId");
    }

    public function show(int $id): void
    {
        $incident = $this->findOrFail(Incident::find($id));

        $this->render('incidents/show', [
            'pageTitle'      => "Incident #$id",
            'incident'       => $incident,
            'logs'           => Log::forIncident($id),
            'actions'        => Action::forIncident($id),
            'users'          => User::all(),
            'linkCandidates' => Auth::can('incidents.write')
                ? Log::linkCandidates($id, $incident['component_id'] ? (int) $incident['component_id'] : null)
                : [],
        ]);
    }

    public function edit(int $id): void
    {
        $this->authorize('incidents.write');
        $this->render('incidents/form', [
            'pageTitle'  => "Modifier l'incident #$id",
            'incident'   => $this->findOrFail(Incident::find($id)),
            'sourceLog'  => null,
            'components' => Component::options(),
            'users'      => User::all(),
        ]);
    }

    public function update(int $id): void
    {
        $this->authorize('incidents.write');
        $this->findOrFail(Incident::find($id));

        $validator = $this->validate(false);
        if ($validator->fails()) {
            $this->backWithErrors("/incidents/$id/edit", $validator);
        }

        Incident::update($id, $this->dataFrom($validator));
        Session::flash('success', 'Incident mis à jour.');
        redirect("/incidents/$id");
    }

    public function updateStatus(int $id): void
    {
        $this->authorize('incidents.write');
        $incident = $this->findOrFail(Incident::find($id));

        $validator = new Validator($_POST);
        $validator
            ->required('status', 'Le statut')->in('status', array_keys(Incident::STATUSES), 'Le statut')
            ->maxLength('root_cause', 2000, 'La cause');
        $newStatus = $validator->value('status');

        // A cause is required to resolve an incident: it is what makes the history useful later.
        $closing = in_array($newStatus, ['resolved', 'closed'], true);
        if ($closing && $validator->value('root_cause') === '' && empty($incident['root_cause'])) {
            $validator->addError('root_cause', 'Indiquez la cause avant de résoudre ou de clore l\'incident.');
        }
        if ($newStatus === $incident['status']) {
            $validator->addError('status', "L'incident a déjà ce statut.");
        }
        if ($validator->fails()) {
            $this->backWithErrors("/incidents/$id", $validator);
        }

        IncidentService::changeStatus($incident, $newStatus, $validator->value('root_cause') ?: null, Auth::id());
        Session::flash('success', 'Statut : ' . Incident::STATUSES[$newStatus] . '.');
        redirect("/incidents/$id");
    }

    public function assign(int $id): void
    {
        $this->authorize('incidents.write');
        $incident = $this->findOrFail(Incident::find($id));

        $assigneeId = (int) ($_POST['assigned_to'] ?? 0) ?: null;
        if ($assigneeId !== null && !User::exists($assigneeId)) {
            abort(422, "Cet utilisateur n'existe pas.");
        }
        if ($assigneeId === ($incident['assigned_to'] !== null ? (int) $incident['assigned_to'] : null)) {
            Session::flash('error', 'Cette personne est déjà responsable de l\'incident.');
            redirect("/incidents/$id");
        }

        IncidentService::assign($incident, $assigneeId, Auth::id());
        Session::flash('success', 'Responsable mis à jour.');
        redirect("/incidents/$id");
    }

    /** Developers can comment too: sharing technical information is part of the job. */
    public function addAction(int $id): void
    {
        $this->authorize('incidents.comment');
        $this->findOrFail(Incident::find($id));

        $validator = new Validator($_POST);
        $validator
            ->required('type', 'Le type')->in('type', array_keys(Action::USER_TYPES), 'Le type')
            ->required('description', 'Le texte')->maxLength('description', 5000, 'Le texte');
        if ($validator->fails()) {
            $this->backWithErrors("/incidents/$id#timeline", $validator);
        }

        IncidentService::addAction($id, $validator->value('type'), $validator->value('description'), Auth::id());
        Session::flash('success', 'Entrée ajoutée à la chronologie.');
        redirect("/incidents/$id#timeline");
    }

    /** Links one or several logs (checkboxes, or a log number typed by hand). */
    public function linkLogs(int $id): void
    {
        $this->authorize('incidents.write');
        $this->findOrFail(Incident::find($id));

        $logIds = array_map('intval', (array) ($_POST['log_ids'] ?? []));
        if (($_POST['log_id'] ?? '') !== '') {
            $logIds[] = (int) $_POST['log_id'];
        }

        $linkedCount = 0;
        foreach (array_unique(array_filter($logIds)) as $logId) {
            $log = Log::find($logId);
            if ($log !== null && IncidentService::attachLog($id, $log, Auth::id())) {
                $linkedCount++;
            }
        }

        if ($linkedCount === 0) {
            Session::flash('error', 'Aucun journal rattaché : numéro introuvable ou déjà lié.');
        } else {
            Session::flash('success', plural($linkedCount, 'journal rattaché', 'journaux rattachés') . '.');
        }
        redirect("/incidents/$id#logs");
    }

    public function unlinkLog(int $id, int $logId): void
    {
        $this->authorize('incidents.write');
        $this->findOrFail(Incident::find($id));

        Incident::unlinkLog($id, $logId);
        Session::flash('success', "Journal #$logId détaché de l'incident.");
        redirect("/incidents/$id#logs");
    }

    private function validate(bool $withAssignee): Validator
    {
        $validator = new Validator($_POST);
        $validator
            ->required('title', 'Le titre')->maxLength('title', 150, 'Le titre')
            ->maxLength('description', 5000, 'La description')
            ->required('severity', 'La gravité')->in('severity', array_keys(Incident::SEVERITIES), 'La gravité')
            ->integer('component_id', 'Le composant');

        $componentId = (int) $validator->value('component_id');
        if ($componentId > 0 && !Component::exists($componentId)) {
            $validator->addError('component_id', "Ce composant n'existe pas.");
        }
        if ($withAssignee) {
            $validator->integer('assigned_to', 'Le responsable');
            $assigneeId = (int) $validator->value('assigned_to');
            if ($assigneeId > 0 && !User::exists($assigneeId)) {
                $validator->addError('assigned_to', "Cet utilisateur n'existe pas.");
            }
        }
        return $validator;
    }

    private function dataFrom(Validator $validator): array
    {
        return [
            'title'        => $validator->value('title'),
            'description'  => $validator->value('description') ?: null,
            'severity'     => $validator->value('severity'),
            'component_id' => (int) $validator->value('component_id') ?: null,
        ];
    }
}
