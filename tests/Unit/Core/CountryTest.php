<?php

declare(strict_types=1);

use App\Modules\Core\Enums\Country;

it('covers the six launch countries, all in XOF', function () {
    expect(array_map(fn (Country $c) => $c->value, Country::cases()))->toBe(['BF', 'ML', 'NE', 'BJ', 'TG', 'CI']);

    foreach (Country::cases() as $country) {
        expect($country->currency())->toBe('XOF')
            ->and(in_array($country->timezone(), timezone_identifiers_list(), true))->toBeTrue()
            ->and($country->dialCode())->toMatch('/^\+22\d$/');
    }
});

it('exposes options for the frontend', function () {
    expect(Country::options()[0])->toBe([
        'code' => 'BF', 'label' => 'Burkina Faso', 'currency' => 'XOF', 'timezone' => 'Africa/Ouagadougou', 'dial_code' => '+226',
    ]);
});
