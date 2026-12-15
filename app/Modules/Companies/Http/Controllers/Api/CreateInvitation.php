<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Invitations\InviteEmployee;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CreateInvitation
{
    public function __invoke(Request $request, WorkspaceQueries $queries, InviteEmployee $invite, PhoneNumbers $phones, OtpChannel $sms): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email:rfc', 'max:190', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without:email'],
            'role' => ['required', Rule::in(array_map(fn (CompanyRole $r) => $r->value, CompanyRole::invitable()))],
        ]);

        $phone = null;
        if (! empty($data['phone'])) {
            $phone = $phones->normalize($data['phone']) ?? throw ValidationException::withMessages(['phone' => 'Numéro de téléphone invalide.']);
        }
        if (empty($data['email']) && ! $sms->isAvailable()) {
            throw ValidationException::withMessages(['email' => "L'envoi de SMS n'est pas encore disponible : indiquez une adresse e-mail."]);
        }

        /** @var User $actor */
        $actor = $request->user();
        $result = $invite->handle(Company::query()->findOrFail($queries->companyId()), $actor, CompanyRole::from($data['role']), [
            'email' => $data['email'] ?? null, 'phone' => $phone, 'first_name' => $data['first_name'] ?? null, 'last_name' => $data['last_name'] ?? null,
        ]);

        // Le lien n'est jamais renvoyé par l'API : il part uniquement vers l'invité.
        return ApiResponse::data($queries->presentInvitation($result['invitation']), 201);
    }
}
