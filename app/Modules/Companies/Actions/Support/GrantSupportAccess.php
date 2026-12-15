<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Support;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Accès support exceptionnel : accordé PAR la compagnie à un membre du support
 * ECOM TOUCH, en lecture seule (rôle Observateur), pour une durée limitée,
 * motivé et journalisé des deux côtés (compagnie et plateforme).
 */
final class GrantSupportAccess
{
    public const MAX_HOURS = 72;

    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, Company $company, User $agent, int $hours, string $reason): CompanyMembership
    {
        $this->guard->authorize($actor, $company->id, 'support_access.create');

        if (! $agent->hasPlatformPermission('platform.support.access')) {
            throw new InvalidArgumentException("Ce compte n'appartient pas au support ECOM TOUCH.");
        }
        if ($hours < 1 || $hours > self::MAX_HOURS) {
            throw new InvalidArgumentException('La durée doit être comprise entre 1 et '.self::MAX_HOURS.' heures.');
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw new InvalidArgumentException('Précisez le motif de la demande de support (10 caractères minimum).');
        }

        $existing = CompanyMembership::query()->where('company_id', $company->id)->where('user_id', $agent->id)->first();
        if ($existing !== null && ! $existing->isSupport()) {
            throw new InvalidArgumentException('Ce compte est déjà collaborateur de la compagnie.');
        }

        $membership = DB::transaction(function () use ($existing, $company, $agent, $actor, $hours, $reason): CompanyMembership {
            $attributes = [
                'role' => CompanyRole::Observer,
                'status' => MembershipStatus::Active->value,
                'kind' => CompanyMembership::KIND_SUPPORT,
                'invited_by' => $actor->id,
                'joined_at' => now(),
                'expires_at' => now()->addHours($hours),
                'revoked_at' => null,
                'suspended_at' => null,
                'status_reason' => trim($reason),
            ];

            if ($existing !== null) {
                $existing->forceFill($attributes)->save();
                DB::table('model_has_roles')->where('company_id', $company->id)->where('model_type', $agent->getMorphClass())->where('model_id', $agent->id)->delete();
                $existing->grantPrimaryRole();

                return $existing;
            }

            return CompanyMembership::query()->create(['company_id' => $company->id, 'user_id' => $agent->id] + $attributes);
        });

        $properties = ['agent_id' => $agent->id, 'hours' => $hours, 'reason' => trim($reason), 'expires_at' => $membership->expires_at?->toIso8601String()];
        $this->audit->record('support_access.granted', $actor, $membership, $properties, $company->id);
        $this->audit->record('support_access.granted', $actor, $company, $properties, false);

        return $membership;
    }
}
