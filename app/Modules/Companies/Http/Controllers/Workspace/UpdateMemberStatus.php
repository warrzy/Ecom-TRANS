<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Members\ChangeMembershipStatus;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UpdateMemberStatus
{
    public function __invoke(Request $request, int $membership, WorkspaceQueries $queries, ChangeMembershipStatus $change): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked'],
            'reason' => ['nullable', 'string', 'max:255', 'required_if:status,revoked'],
        ], ['reason.required_if' => 'Indiquez le motif de la révocation.']);
        $m = $queries->membership($membership);
        $status = MembershipStatus::from($data['status']);
        /** @var User $actor */
        $actor = $request->user();

        $message = match ($status) {
            MembershipStatus::Active => "{$m->user->full_name} est réactivé.",
            MembershipStatus::Suspended => "{$m->user->full_name} est suspendu.",
            MembershipStatus::Revoked => "L'accès de {$m->user->full_name} est révoqué.",
        };

        return WorkspaceAction::run(fn () => $change->handle($actor, $m, $status, $data['reason'] ?? null), $message);
    }
}
