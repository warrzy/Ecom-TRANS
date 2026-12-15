<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Support;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Fin d'un accès support : par la compagnie (actor) ou par expiration (actor null).
 */
final class RevokeSupportAccess
{
    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(?User $actor, CompanyMembership $membership): void
    {
        if (! $membership->isSupport()) {
            throw new InvalidArgumentException("Cette appartenance n'est pas un accès support.");
        }
        if ($actor !== null) {
            $this->guard->authorize($actor, $membership->company_id, 'support_access.delete');
        }

        DB::transaction(function () use ($membership): void {
            $membership->forceFill(['status' => MembershipStatus::Revoked->value, 'revoked_at' => now()])->save();
            DB::table('model_has_roles')->where('company_id', $membership->company_id)
                ->where('model_type', (new User)->getMorphClass())->where('model_id', $membership->user_id)->delete();
            User::query()->whereKey($membership->user_id)->where('current_company_id', $membership->company_id)->update(['current_company_id' => null]);
        });

        $action = $actor === null ? 'support_access.expired' : 'support_access.revoked';
        $this->audit->record($action, $actor, $membership, ['agent_id' => $membership->user_id], $membership->company_id);
        $this->audit->record($action, $actor, $membership->company, ['agent_id' => $membership->user_id], false);
    }
}
