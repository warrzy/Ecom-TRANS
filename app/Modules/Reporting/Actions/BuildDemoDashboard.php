<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Actions;

use App\Modules\Reporting\Demo\DemoCatalog;
use App\Modules\Reporting\Demo\DemoDataset;
use Carbon\CarbonImmutable;

final class BuildDemoDashboard
{
    public function dataset(string $company, ?string $agency, ?CarbonImmutable $now = null): DemoDataset
    {
        return new DemoDataset($company, $agency, $now ?? CarbonImmutable::now(config('app.timezone')));
    }

    /**
     * Context shared by every dashboard response.
     *
     * @return array<string, mixed>
     */
    public function context(string $company, ?string $agency): array
    {
        return [
            'is_demo' => true,
            'filters' => ['company' => $company, 'agency' => $agency],
            'companies' => DemoCatalog::companies(),
            'agencies' => DemoCatalog::agencies($company),
            'cities' => DemoCatalog::cities(),
            'currency' => 'XOF',
            'generated_at' => CarbonImmutable::now(config('app.timezone'))->toIso8601String(),
        ];
    }
}
