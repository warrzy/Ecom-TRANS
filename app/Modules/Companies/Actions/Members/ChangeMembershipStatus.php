<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Members;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Notifications\MembershipStatusChanged;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Suspension, réactivation et révocation d'une appartenance. Une révocation
 * est définitive (retrait de tous les rôles) ; une suspension est réversible.
 * Le compte utilisateur reste intact : il peut appartenir à d'autres compagnies.
 */
final class ChangeMembershipStatus
{
    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, CompanyMembership $membership, MembershipStatus $status, ?string $reason = null): CompanyMembership
    {
        $permission = $status === MembershipStatus::Revoked ? 'members.delete' : 'members.update';
        $this->guard->authorize($actor, $membership->company_id, $permission);
        $this->guard->assertCanManage($actor, $membership);

        $current = $membership->statusEnum();
        if ($current === MembershipStatus::Revoked) {
            throw new InvalidArgumentException('Cette appartenance est révoquée : envoyez une nouvelle invitation.');
        }
        if ($current === $status) {
            return $membership;
        }
        if ($status !== MembershipStatus::Active) {
            $this->guard->assertNotLastOwner($membership);
        }

        DB::transaction(function () use ($membership, $status, $reason): void {
            $membership->forceFill([
                'status' => $status->value,
                'status_reason' => $reason,
                'suspended_at' => $status === MembershipStatus::Suspended ? now() : null,
                'revoked_at' => $status === MembershipStatus::Revoked ? now() : $membership->revoked_at,
            ])->save();

            if ($status === MembershipStatus::Revoked) {
                DB::table('model_has_roles')->where('company_id', $membership->company_id)
                    ->where('model_type', (new User)->getMorphClass())->where('model_id', $membership->user_id)->delete();
            }
            if ($status !== MembershipStatus::Active) {
                User::query()->whereKey($membership->user_id)->where('current_company_id', $membership->company_id)->update(['current_company_id' => null]);
            }
        });
        Cache::forget(ActiveCompany::menuCacheKey($membership->user_id));
        if ($membership->user->email !== null) {
            $membership->user->notify(new MembershipStatusChanged($membership->refresh(), $status));
        }

        $this->audit->record('member.'.match ($status) {
            MembershipStatus::Active => 'reactivated',
            MembershipStatus::Suspended => 'suspended',
            MembershipStatus::Revoked => 'revoked',
        }, $actor, $membership, ['member_id' => $membership->user_id, 'reason' => $reason], $membership->company_id);

        return $membership->refresh();
    }
}
