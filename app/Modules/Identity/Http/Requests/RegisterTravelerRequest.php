<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Http\Requests\Concerns\NormalizesPhone;
use App\Modules\Identity\Rules\ValidPhoneNumber;
use App\Modules\Identity\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Seuls les champs listés ici sont transmis à l'action : un champ « role »,
 * « account_type » ou « status » envoyé par le client est ignoré.
 */
final class RegisterTravelerRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'required_without:email', new ValidPhoneNumber, Rule::unique('users', 'phone')],
            'country_code' => ['required', Rule::enum(Country::class)],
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
            'email.unique' => 'Impossible de créer un compte avec ces informations. Si vous avez déjà un compte, connectez-vous ou réinitialisez votre mot de passe.',
            'phone.unique' => 'Impossible de créer un compte avec ces informations. Si vous avez déjà un compte, connectez-vous ou réinitialisez votre mot de passe.',
            'email.required_without' => 'Indiquez une adresse e-mail ou un numéro de téléphone.',
            'phone.required_without' => 'Indiquez un numéro de téléphone ou une adresse e-mail.',
            'terms.accepted' => 'Vous devez accepter les conditions d\'utilisation.',
        ];
    }
}
