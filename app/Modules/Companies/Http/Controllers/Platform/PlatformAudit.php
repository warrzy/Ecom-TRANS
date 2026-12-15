<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Platform;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Support\AuditPresenter;
use App\Modules\Tenancy\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

/** Journal de la plateforme : événements sans compagnie (validations, accès support…). */
final class PlatformAudit
{
    public function __invoke(TenantContext $tenant): Response
    {
        $page = $tenant->runAsLandlord(fn () => AuditLog::query()->with('actor')->whereNull('company_id')->latest('id')->paginate(25));

        return Inertia::render('platform/Audit', [
            'entries' => collect($page->items())->map(fn (AuditLog $l) => AuditPresenter::present($l))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
        ]);
    }
}
