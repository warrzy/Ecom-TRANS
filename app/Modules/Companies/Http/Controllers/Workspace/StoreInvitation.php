<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Actions\Invitations\InviteEmployee;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StoreInvitation
{
    public function __invoke(Request $request, WorkspaceQueries $queries, InviteEmployee $invite, PhoneNumbers $phones, OtpChannel $sms): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email:rfc', 'max:190', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'role' => ['required', Rule::in(array_map(fn (CompanyRole $r) => $r->value, CompanyRole::invitable()))],
        ], [
            'email.required_without' => 'Indiquez une adresse e-mail ou un numéro de téléphone.',
            'phone.required_without' => 'Indiquez une adresse e-mail ou un numéro de téléphone.',
        ]);

        $phone = null;
        if (! empty($data['phone'])) {
            $phone = $phones->normalize($data['phone']) ?? throw ValidationException::withMessages(['phone' => 'Numéro de téléphone invalide.']);
        }

        // Jamais d'invitation « envoyée » qui ne part pas : sans fournisseur SMS, l'e-mail est requis.
        if (empty($data['email']) && ! $sms->isAvailable()) {
            throw ValidationException::withMessages(['email' => "L'envoi de SMS n'est pas encore disponible : indiquez une adresse e-mail."]);
        }

        $company = Company::query()->findOrFail($queries->companyId());
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $invite->handle($company, $actor, CompanyRole::from($data['role']), [
            'email' => $data['email'] ?? null,
            'phone' => $phone,
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
        ]), 'Invitation envoyée.');
    }
}
