<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Http\Requests\Concerns\NormalizesPhone;
use App\Modules\Identity\Rules\ValidPhoneNumber;
use App\Modules\Identity\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterCompanyRequest extends FormRequest
{
    use NormalizesPhone;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        $this->normalizeEmail();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'country_code' => ['required', Rule::enum(Country::class)],
            'city' => ['required', 'string', 'max:80'],
            'fleet_size' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'message' => ['nullable', 'string', 'max:2000'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', new ValidPhoneNumber, Rule::unique('users', 'phone')],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
            'terms' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Impossible d\'enregistrer la demande avec ces informations. Si vous avez déjà un compte, connectez-vous.',
            'phone.unique' => 'Impossible d\'enregistrer la demande avec ces informations. Si vous avez déjà un compte, connectez-vous.',
            'terms.accepted' => 'Vous devez accepter les conditions d\'utilisation.',
        ];
    }
}
