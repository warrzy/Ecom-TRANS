<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Http\Requests;

use App\Modules\Reporting\Demo\DemoCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DemoDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $company = $this->company();

        return [
            'company' => ['sometimes', 'string', Rule::in(array_column(DemoCatalog::companies(), 'slug'))],
            'agency' => ['sometimes', 'nullable', 'string', Rule::in(array_column(DemoCatalog::agencies($company), 'slug'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company.in' => 'Compagnie de démonstration inconnue.',
            'agency.in' => 'Cette agence n\'appartient pas à la compagnie sélectionnée.',
        ];
    }

    public function company(): string
    {
        $value = $this->query('company');

        return is_string($value) && in_array($value, array_column(DemoCatalog::companies(), 'slug'), true)
            ? $value
            : DemoCatalog::companies()[0]['slug'];
    }

    public function agency(): ?string
    {
        $value = $this->validated('agency');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
