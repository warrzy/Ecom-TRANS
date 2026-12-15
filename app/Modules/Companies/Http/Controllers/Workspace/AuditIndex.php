<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Support\AuditPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Journal d'audit de la compagnie active (filtré par BelongsToTenant). */
final class AuditIndex
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate(['action' => ['nullable', 'string', 'max:60']]);
        $page = AuditLog::query()->with('actor')
            ->when($filters['action'] ?? null, fn ($q, string $a) => $q->where('action', 'like', $a.'%'))
            ->latest('id')->paginate(25)->withQueryString();

        return Inertia::render('workspace/audit/Index', [
            'filters' => ['action' => $filters['action'] ?? ''],
            'entries' => collect($page->items())->map(fn (AuditLog $l) => AuditPresenter::present($l))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            'groups' => [
                ['value' => 'member', 'label' => 'Collaborateurs'],
                ['value' => 'invitation', 'label' => 'Invitations'],
                ['value' => 'role', 'label' => 'Rôles'],
                ['value' => 'support_access', 'label' => 'Accès support'],
                ['value' => 'company', 'label' => 'Compagnie'],
            ],
        ]);
    }
}
