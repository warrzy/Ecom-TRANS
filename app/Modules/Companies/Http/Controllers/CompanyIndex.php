<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers;

use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Sélecteur de compagnie : toutes les appartenances de l'utilisateur, utilisables ou non. */
final class CompanyIndex
{
    public function __invoke(Request $request, ActiveCompany $active): Response
    {
        /** @var User $user */
        $user = $request->user();
        $current = $active->current()?->company_id;

        $memberships = CompanyMembership::query()->with('company')
            ->where('user_id', $user->id)
            ->where('status', '!=', 'revoked')
            ->orderByDesc('last_active_at')->orderBy('id')
            ->get();

        return Inertia::render('companies/Index', [
            'companies' => $memberships->map(fn (CompanyMembership $m): array => [
                'uuid' => $m->company->uuid,
                'name' => $m->company->name,
                'country' => $m->company->country_code->label(),
                'role' => $m->role->label(),
                'kind' => $m->kind,
                'status' => $m->status,
                'status_label' => $m->statusEnum()->label(),
                'company_active' => $m->company->isActive(),
                'usable' => $m->isUsable(),
                'expires_at' => $m->expires_at?->toIso8601String(),
                'current' => $m->company_id === $current,
                'last_active_at' => $m->last_active_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
