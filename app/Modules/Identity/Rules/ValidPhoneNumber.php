<?php

declare(strict_types=1);

namespace App\Modules\Identity\Rules;

use App\Modules\Identity\Support\PhoneNumbers;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valide un numéro déjà normalisé (E.164) appartenant à un pays pris en charge.
 */
final class ValidPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || app(PhoneNumbers::class)->normalize($value) !== $value) {
            $fail('Ce numéro de téléphone est invalide ou son pays n\'est pas pris en charge.');
        }
    }
}
