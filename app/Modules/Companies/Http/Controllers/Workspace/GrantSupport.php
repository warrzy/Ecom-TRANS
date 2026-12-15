<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Support\GrantSupportAccess;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class GrantSupport
{
    public function __invoke(Request $request, WorkspaceQueries $queries, GrantSupportAccess $grant): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'hours' => ['required', 'integer', 'min:1', 'max:'.GrantSupportAccess::MAX_HOURS],
            'reason' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        // Message identique que le compte existe ou non : pas d'énumération des comptes ECOM TOUCH.
        $agent = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->whereNotNull('platform_role')->first();
        if ($agent === null || ! $agent->hasPlatformPermission('platform.support.access')) {
            throw ValidationException::withMessages(['email' => 'Aucun agent du support ECOM TOUCH ne correspond à cette adresse.']);
        }

        $company = Company::query()->findOrFail($queries->companyId());
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $grant->handle($actor, $company, $agent, (int) $data['hours'], $data['reason']), "Accès support accordé pour {$data['hours']} h.");
    }
}
