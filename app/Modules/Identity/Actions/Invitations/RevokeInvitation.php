<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;

final class RevokeInvitation
{
    public function __construct(private readonly SecurityLog $log, private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    public function handle(CompanyInvitation $invitation, User $actor): void
    {
        if (! $this->guard->permissionsOf($actor, $invitation->company_id)->contains('members.create')) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à révoquer cette invitation.");
        }

        if ($invitation->state() === 'pending') {
            $invitation->forceFill(['revoked_at' => now()])->save();
            $this->log->record(SecurityEventType::InvitationRevoked, $actor, ['invitation_id' => $invitation->id]);
            $this->audit->record('invitation.revoked', $actor, $invitation, [], $invitation->company_id);
        }
    }
}
