<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Reporting\Actions\BuildDemoDashboard;
use App\Modules\Reporting\Http\Requests\DemoDashboardRequest;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Demonstration dashboard fed by fictitious, deterministic data.
 * Charts are deferred props so the page renders immediately with skeletons.
 */
final class DemoDashboardController
{
    public function __invoke(DemoDashboardRequest $request, BuildDemoDashboard $build): Response
    {
        $company = $request->company();
        $agency = $request->agency();
        $data = $build->dataset($company, $agency);

        return Inertia::render('dashboard/Index', [
            'demo' => $build->context($company, $agency),
            'kpis' => $data->kpis(),
            'departures' => $data->upcoming(),
            'activities' => $data->activities(),
            'salesTrend' => Inertia::defer(fn (): array => $data->salesTrend(14), 'charts'),
            'salesByAgency' => Inertia::defer(fn (): array => $data->salesByAgency(), 'charts'),
            'topRoutes' => Inertia::defer(fn (): array => $data->topRoutes(5), 'charts'),
        ]);
    }
}
