<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Concerns;

use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Convertit « phone » (+ « phone_country ») en E.164 avant validation.
 * Une saisie invalide est conservée telle quelle pour que la règle échoue.
 *
 * @mixin FormRequest
 */
trait NormalizesPhone
{
    protected function normalizePhone(string $field = 'phone'): void
    {
        $raw = $this->input($field);

        if (! is_string($raw) || trim($raw) === '') {
            $this->merge([$field => null]);

            return;
        }

        $country = $this->input('phone_country');
        $normalized = app(PhoneNumbers::class)->normalize($raw, is_string($country) ? $country : null);
        $this->merge([$field => $normalized ?? $raw]);
    }

    protected function normalizeEmail(string $field = 'email'): void
    {
        $email = $this->input($field);
        $this->merge([$field => is_string($email) && trim($email) !== '' ? mb_strtolower(trim($email)) : null]);
    }
}
