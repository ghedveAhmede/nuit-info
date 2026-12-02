<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Component;
use App\Models\Incident;
use App\Models\Log;
use App\Models\User;

class ComponentController extends Controller
{
    public function index(): void
    {
        $filters = [
            'status' => (string) ($_GET['status'] ?? ''),
            'type'   => (string) ($_GET['type'] ?? ''),
        ];

        $this->render('components/index', [
            'pageTitle'  => 'Composants',
            'filters'    => $filters,
            'components' => Component::allWithActivity($filters),
        ]);
    }

    public function show(int $id): void
    {
        $component = $this->findOrFail(Component::find($id));

        // Build a 14-day series with zeros for quiet days.
        $perDay = [];
        foreach (Component::dailyErrors($id) as $row) {
            $perDay[$row['day']] = (int) $row['total'];
        }
        $chart = ['labels' => [], 'data' => []];
        for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
            $day = date('Y-m-d', strtotime("-$daysAgo days"));
            $chart['labels'][] = date('d/m', strtotime($day));
            $chart['data'][] = $perDay[$day] ?? 0;
        }

        $this->render('components/show', [
            'pageTitle' => $component['name'],
            'component' => $component,
            'logs'      => Log::forComponent($id, 15),
            'logCount'  => Component::countLogs($id),
            'incidents' => Incident::forComponent($id),
            'chart'     => $chart,
        ]);
    }

    public function create(): void
    {
        $this->authorize('components.write');
        $this->render('components/form', [
            'pageTitle' => 'Nouveau composant',
            'component' => null,
            'users'     => User::all(),
        ]);
    }

    public function store(): void
    {
        $this->authorize('components.write');
        $validator = $this->validate(null);
        if ($validator->fails()) {
            $this->backWithErrors('/components/create', $validator);
        }

        $id = Component::create($this->dataFrom($validator));
        Session::flash('success', 'Composant créé.');
        redirect("/components/$id");
    }

    public function edit(int $id): void
    {
        $this->authorize('components.write');
        $this->render('components/form', [
            'pageTitle' => 'Modifier le composant',
            'component' => $this->findOrFail(Component::find($id)),
            'users'     => User::all(),
        ]);
    }

    public function update(int $id): void
    {
        $this->authorize('components.write');
        $this->findOrFail(Component::find($id));

        $validator = $this->validate($id);
        if ($validator->fails()) {
            $this->backWithErrors("/components/$id/edit", $validator);
        }

        Component::update($id, $this->dataFrom($validator));
        Session::flash('success', 'Composant mis à jour.');
        redirect("/components/$id");
    }

    /** Quick status change from the component page (e.g. "down" during an outage). */
    public function updateStatus(int $id): void
    {
        $this->authorize('components.write');
        $this->findOrFail(Component::find($id));

        $status = (string) ($_POST['status'] ?? '');
        if (!isset(Component::STATUSES[$status])) {
            abort(422, 'Statut inconnu.');
        }

        Component::updateStatus($id, $status);
        Session::flash('success', 'État du composant : ' . Component::STATUSES[$status] . '.');
        redirect("/components/$id");
    }

    public function destroy(int $id): void
    {
        $this->authorize('components.delete');
        $component = $this->findOrFail(Component::find($id));

        // Logs keep their history: a component with logs cannot be deleted.
        if (Component::countLogs($id) > 0) {
            Session::flash('error', "Impossible de supprimer « {$component['name']} » : des journaux y sont rattachés. Passez-le plutôt en maintenance.");
            redirect("/components/$id");
        }

        Component::delete($id);
        Session::flash('success', 'Composant supprimé.');
        redirect('/components');
    }

    private function validate(?int $componentId): Validator
    {
        $validator = new Validator($_POST);
        $validator
            ->required('name', 'Le nom')->maxLength('name', 100, 'Le nom')
            ->required('type', 'Le type')->in('type', array_keys(Component::TYPES), 'Le type')
            ->required('environment', "L'environnement")->in('environment', array_keys(Component::ENVIRONMENTS), "L'environnement")
            ->required('status', "L'état")->in('status', array_keys(Component::STATUSES), "L'état")
            ->maxLength('host', 150, "L'hôte")
            ->maxLength('description', 2000, 'La description')
            ->integer('owner_id', 'Le responsable');

        if (Component::nameIsTaken($validator->value('name'), $componentId)) {
            $validator->addError('name', 'Un composant porte déjà ce nom.');
        }
        $ownerId = (int) $validator->value('owner_id');
        if ($ownerId > 0 && !User::exists($ownerId)) {
            $validator->addError('owner_id', "Cet utilisateur n'existe pas.");
        }
        return $validator;
    }

    private function dataFrom(Validator $validator): array
    {
        return [
            'name'        => $validator->value('name'),
            'type'        => $validator->value('type'),
            'environment' => $validator->value('environment'),
            'status'      => $validator->value('status'),
            'host'        => $validator->value('host') ?: null,
            'description' => $validator->value('description') ?: null,
            'owner_id'    => (int) $validator->value('owner_id') ?: null,
        ];
    }
}
