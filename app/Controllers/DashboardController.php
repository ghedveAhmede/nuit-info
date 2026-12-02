<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Incident;
use App\Services\StatsService;

class DashboardController extends Controller
{
    public function index(): void
    {
        $today = date('Y-m-d');
        $twoWeeksAgo = date('Y-m-d', strtotime('-13 days'));

        $this->render('dashboard/index', [
            'pageTitle'   => 'Tableau de bord',
            'brief'       => StatsService::shiftBrief(),
            'figures'     => StatsService::weeklyFigures(),
            'chart'       => StatsService::dailySeverity($twoWeeksAgo, $today),
            'recentErrors'=> StatsService::recentErrors(8),
            'attention'   => StatsService::componentsNeedingAttention(),
            'incidents'   => array_slice(Incident::list('active'), 0, 6),
        ]);
    }
}
