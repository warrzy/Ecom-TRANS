<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Platform;

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Models\CompanyMembership;
use Inertia\Inertia;
use Inertia\Response;

/** Liste des compagnies clientes (fiche d'identité et effectif, aucune donnée métier). */
final class PlatformCompanies
{
    public function __invoke(): Response
    {
        $members = CompanyMembership::query()->where('kind', CompanyMembership::KIND_MEMBER)->where('status', 'active')
            ->selectRaw('company_id, count(*) as total')->groupBy('company_id')->pluck('total', 'company_id');

        return Inertia::render('platform/Companies', [
            'companies' => Company::query()->orderBy('name')->get()->map(fn (Company $c) => [
                'uuid' => $c->uuid,
                'name' => $c->name,
                'legal_name' => $c->legal_name,
                'country' => $c->country_code->label(),
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'members' => (int) ($members[$c->id] ?? 0),
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
