<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Http\Requests\Concerns\NormalizesPhone;
use App\Modules\Identity\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

final class ResetPasswordRequest extends FormRequest
{
    use NormalizesPhone;

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->normalizeEmail();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required_without:code', 'nullable', 'string'],
            'email' => ['required_with:token', 'nullable', 'email'],
            'code' => ['required_without:token', 'nullable', 'string', 'max:10'],
            'phone' => ['required_with:code', 'nullable', 'string', 'max:25'],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ];
    }
}
