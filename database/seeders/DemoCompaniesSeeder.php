<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Companies\Enums\CompanyStatus;
use App\Modules\Companies\Models\Company;
use App\Modules\Core\Enums\Country;
use App\Modules\Reporting\Demo\DemoCatalog;
use Illuminate\Database\Seeder;

/**
 * Compagnies fictives de démonstration (idempotent, jamais en production).
 */
class DemoCompaniesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DemoCatalog::companies() as $demo) {
            $country = Country::from($demo['country']);

            Company::query()->updateOrCreate(['slug' => $demo['slug']], [
                'name' => $demo['name'],
                'country_code' => $country,
                'currency' => $country->currency(),
                'timezone' => $country->timezone(),
                'status' => CompanyStatus::Active,
                'settings' => ['is_demo' => true],
            ]);
        }
    }
}
