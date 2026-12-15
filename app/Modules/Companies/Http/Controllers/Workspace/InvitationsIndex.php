<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\CompanyInvitation;
use Inertia\Inertia;
use Inertia\Response;

final class InvitationsIndex
{
    public function __invoke(WorkspaceQueries $queries): Response
    {
        $invitations = CompanyInvitation::query()->where('company_id', $queries->companyId())->latest('id')->limit(200)->get();

        return Inertia::render('workspace/invitations/Index', [
            'invitations' => $invitations->map(fn (CompanyInvitation $i) => $queries->presentInvitation($i))->values(),
            'invitable' => collect(CompanyRole::invitable())->map(fn (CompanyRole $r) => ['value' => $r->value, 'label' => $r->label()])->values(),
            'smsAvailable' => app(OtpChannel::class)->isAvailable(),
        ]);
    }
}
