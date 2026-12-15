<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Roles\SaveCustomRole;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Création (sans identifiant) ou modification d'un rôle personnalisé. */
final class SaveRole
{
    public function __invoke(Request $request, WorkspaceQueries $queries, SaveCustomRole $save, ?int $role = null): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'max:60'],
        ], ['permissions.required' => 'Cochez au moins une permission.']);

        $company = Company::query()->findOrFail($queries->companyId());
        $existing = $role !== null ? $queries->role($role) : null;
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(
            fn () => $save->handle($actor, $company, $data['label'], array_values($data['permissions']), $data['description'] ?? null, $existing),
            $existing === null ? 'Rôle créé.' : 'Rôle mis à jour.',
        );
    }
}
