<?php

declare(strict_types=1);

use App\Modules\Core\Support\Money;

it('formats XOF amounts the French way without decimals', function () {
    expect(Money::xof(1250000)->format())->toBe("1\u{202F}250\u{202F}000\u{00A0}FCFA")
        ->and(Money::xof(0)->format())->toBe("0\u{00A0}FCFA");
});

it('adds, subtracts and multiplies immutably', function () {
    $a = Money::xof(7500);
    $b = $a->multiply(3)->subtract(Money::xof(500))->add(Money::xof(1000));

    expect($b->amount)->toBe(23000)->and($a->amount)->toBe(7500);
});

it('refuses mixing currencies', function () {
    Money::xof(100)->add(new Money(100, 'EUR'));
})->throws(InvalidArgumentException::class);

it('rejects invalid currency codes', function () {
    new Money(10, 'fcfa');
})->throws(InvalidArgumentException::class);

it('serializes to JSON with a formatted value', function () {
    expect(json_decode((string) json_encode(Money::xof(2500)), true))
        ->toBe(['amount' => 2500, 'currency' => 'XOF', 'formatted' => "2\u{202F}500\u{00A0}FCFA"]);
});
