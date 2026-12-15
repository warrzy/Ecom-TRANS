<?php

declare(strict_types=1);

use App\Modules\Companies\Enums\CompanyStatus;
use App\Modules\Companies\Models\Company;
use App\Modules\Core\Enums\Country;

it('generates uuid and slug and casts enums', function () {
    $company = Company::create(['name' => 'Rakieta Transport', 'country_code' => 'BF', 'status' => 'active']);

    expect($company->uuid)->toMatch('/^[0-9a-f-]{36}$/')
        ->and($company->slug)->toBe('rakieta-transport')
        ->and($company->country_code)->toBe(Country::BurkinaFaso)
        ->and($company->status)->toBe(CompanyStatus::Active)
        ->and($company->isActive())->toBeTrue()
        ->and($company->fresh()->currency)->toBe('XOF');
});

it('soft deletes companies', function () {
    $company = Company::factory()->suspended()->create();
    $company->delete();

    expect(Company::count())->toBe(0)->and(Company::withTrashed()->count())->toBe(1);
});
