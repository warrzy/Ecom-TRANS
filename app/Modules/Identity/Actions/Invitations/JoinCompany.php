<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Invitations;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Un utilisateur déjà inscrit rejoint une compagnie supplémentaire grâce à
 * une invitation adressée à SON e-mail ou SON téléphone (multi-compagnies).
 */
final class JoinCompany
{
    public function __construct(private readonly SecurityLog $log, private readonly AuditLogger $audit) {}

    public static function matches(CompanyInvitation $invitation, User $user): bool
    {
        return ($invitation->email !== null && $user->email !== null && Str::lower($user->email) === $invitation->email)
            || ($invitation->email === null && $invitation->phone !== null && $user->phone === $invitation->phone);
    }

    public function handle(CompanyInvitation $invitation, User $user): CompanyMembership
    {
        if ($invitation->state() !== 'pending') {
            throw new InvalidArgumentException(AcceptInvitation::message($invitation->state()));
        }
        if (! self::matches($invitation, $user)) {
            throw new InvalidArgumentException('Cette invitation est destinée à un autre compte. Déconnectez-vous puis utilisez le compte invité.');
        }

        $existing = CompanyMembership::query()->where('company_id', $invitation->company_id)->where('user_id', $user->id)->first();
        if ($existing !== null && $existing->status === MembershipStatus::Active->value && ! $existing->isSupport()) {
            throw new InvalidArgumentException('Vous êtes déjà collaborateur de cette compagnie.');
        }

        $membership = DB::transaction(function () use ($invitation, $user, $existing): CompanyMembership {
            $attributes = [
                'role' => $invitation->role,
                'status' => MembershipStatus::Active->value,
                'kind' => CompanyMembership::KIND_MEMBER,
                'invited_by' => $invitation->invited_by,
                'joined_at' => now(),
                'expires_at' => null,
                'suspended_at' => null,
                'revoked_at' => null,
                'status_reason' => null,
            ];

            if ($existing !== null) {
                // Ancienne appartenance (révoquée, suspendue ou support) : on repart des seuls droits de l'invitation.
                DB::table('model_has_roles')->where('company_id', $invitation->company_id)
                    ->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete();
                $existing->forceFill($attributes)->save();
                $existing->grantPrimaryRole();
                $membership = $existing;
            } else {
                $membership = CompanyMembership::query()->create(['company_id' => $invitation->company_id, 'user_id' => $user->id] + $attributes);
            }

            $invitation->forceFill(['accepted_at' => now(), 'accepted_user_id' => $user->id])->save();

            return $membership;
        });

        $this->audit->record('member.joined', $user, $invitation, ['role' => $invitation->role->value, 'invited_by' => $invitation->invited_by, 'existing_account' => true], $invitation->company_id);
        $this->log->record(SecurityEventType::InvitationAccepted, $user, ['invitation_id' => $invitation->id, 'company_id' => $invitation->company_id]);

        return $membership;
    }
}
