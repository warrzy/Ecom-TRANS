<?php

declare(strict_types=1);

use App\Modules\Core\Support\ModuleRegistry;

it('discovers active modules by their service provider', function () {
    $registry = new ModuleRegistry(app_path('Modules'));

    expect($registry->active())->toBe(['Audit', 'Companies', 'Identity', 'Notifications', 'Reporting', 'Tenancy'])
        ->and($registry->all())->toHaveCount(33)
        ->and($registry->planned())->toContain('Ticketing', 'Payments', 'Parcels')
        ->and($registry->planned())->not->toContain('Core', 'Tenancy', 'Identity', 'Audit');
});

it('documents every module with a README', function () {
    foreach ((new ModuleRegistry(app_path('Modules')))->all() as $module) {
        expect(app_path("Modules/{$module}/README.md"))->toBeFile();
    }
});
