<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
            'website' => ['prohibited'], // pot de miel anti-robots
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['identifier' => 'e-mail ou téléphone'];
    }

    public function throttleKey(): string
    {
        return 'login:'.sha1(mb_strtolower(trim((string) $this->input('identifier')))).'|'.$this->ip();
    }
}
