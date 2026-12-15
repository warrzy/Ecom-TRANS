<?php

declare(strict_types=1);

use App\Modules\Identity\Support\PhoneNumbers;

dataset('valid numbers', [
    'Burkina Faso national' => ['70 12 34 56', 'BF', '+22670123456'],
    'Burkina Faso international' => ['+226 70 12 34 56', null, '+22670123456'],
    'Burkina Faso 00 prefix' => ['00226 70123456', 'BF', '+22670123456'],
    'Mali' => ['+223 65 01 23 45', null, '+22365012345'],
    'Niger' => ['+227 93 12 34 56', null, '+22793123456'],
    'Bénin (10 chiffres)' => ['+229 01 90 01 12 34', null, '+2290190011234'],
    'Togo' => ['+228 90 11 22 33', null, '+22890112233'],
    "Côte d'Ivoire" => ['+225 07 01 02 03 04', null, '+2250701020304'],
    'Sénégal' => ['+221 77 123 45 67', null, '+221771234567'],
    'France' => ['06 12 34 56 78', 'FR', '+33612345678'],
]);

it('normalizes supported numbers to E.164', function (string $input, ?string $country, string $expected) {
    expect(app(PhoneNumbers::class)->normalize($input, $country))->toBe($expected);
})->with('valid numbers');

it('rejects invalid or unsupported numbers', function (string $input) {
    expect(app(PhoneNumbers::class)->normalize($input))->toBeNull();
})->with(['', '12', 'abc', '+226 12', '+1 202 555 0143', '+44 7911 123456', 'drop table users']);

it('offers the eight configured countries with dial codes', function () {
    $options = collect(app(PhoneNumbers::class)->options())->pluck('dial_code', 'code')->all();

    expect($options)->toBe(['BF' => '+226', 'ML' => '+223', 'NE' => '+227', 'BJ' => '+229', 'TG' => '+228', 'CI' => '+225', 'SN' => '+221', 'FR' => '+33']);
});

it('masks and displays numbers', function () {
    $phones = app(PhoneNumbers::class);

    expect($phones->mask('+22670123456'))->toBe('+226 •• •• 34 56')
        ->and($phones->display('+22670123456'))->toBe('+226 70 12 34 56');
});
