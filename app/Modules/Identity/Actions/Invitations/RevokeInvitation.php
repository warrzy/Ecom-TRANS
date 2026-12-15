<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;

final class RevokeInvitation
{
    public function __construct(private readonly SecurityLog $log) {}

    public function handle(CompanyInvitation $invitation, User $actor): void
    {
        $membership = CompanyMembership::query()->where('company_id', $invitation->company_id)->where('user_id', $actor->id)->first();

        if ($membership === null || ! $membership->role->canInvite()) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à révoquer cette invitation.");
        }

        if ($invitation->state() === 'pending') {
            $invitation->forceFill(['revoked_at' => now()])->save();
            $this->log->record(SecurityEventType::InvitationRevoked, $actor, ['invitation_id' => $invitation->id]);
        }
    }
}
