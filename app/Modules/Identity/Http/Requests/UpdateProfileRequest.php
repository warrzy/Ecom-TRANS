<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Http\Requests\Concerns\NormalizesPhone;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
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
        /** @var User $user */
        $user = $this->user();

        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'required_without:email', new ValidPhoneNumber, Rule::unique('users', 'phone')->ignore($user->id)],
            'country_code' => ['nullable', Rule::enum(Country::class)],
            'city' => ['nullable', 'string', 'max:80'],
            'locale' => ['required', Rule::in(['fr', 'en'])],
            'timezone' => ['required', 'timezone:all'],
            'notifications' => ['array'],
            'notifications.email' => ['boolean'],
            'notifications.sms' => ['boolean'],
            'notifications.whatsapp' => ['boolean'],
            'notifications.marketing' => ['boolean'],
            'display' => ['array'],
            'display.theme' => [Rule::in(['light', 'dark', 'auto'])],
            'display.density' => [Rule::in(['comfortable', 'compact'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => 'Cette adresse e-mail est déjà utilisée.', 'phone.unique' => 'Ce numéro est déjà utilisé.'];
    }
}
