<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;

/**
 * Compagnie active d'un utilisateur : la seule qui alimente le TenantContext
 * et l'équipe Spatie (donc les données ET les permissions visibles).
 *
 * Ordre de résolution : choix de la session (ou en-tête X-Company pour l'API)
 * → dernière compagnie mémorisée → première appartenance utilisable. Une
 * appartenance suspendue, révoquée, expirée ou une compagnie inactive n'est
 * jamais retenue : sans compagnie valide, aucune donnée métier n'est visible.
 */
final class ActiveCompany
{
    public const SESSION_KEY = 'active_company_id';

    private ?CompanyMembership $membership = null;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PermissionRegistrar $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function resolve(User $user, ?Session $session, ?string $requestedUuid = null): ?CompanyMembership
    {
        $candidates = [];
        if ($requestedUuid !== null) {
            $candidates[] = Company::query()->where('uuid', $requestedUuid)->value('id');
        } else {
            $candidates[] = $session?->get(self::SESSION_KEY);
            $candidates[] = $user->current_company_id;
        }

        foreach ($candidates as $companyId) {
            if (is_numeric($companyId) && ($membership = $this->usableMembership($user, (int) $companyId)) !== null) {
                return $this->activate($membership, $session, $user);
            }
        }

        if ($requestedUuid !== null) {
            // Une compagnie explicitement demandée et non autorisée n'est jamais remplacée par une autre.
            $this->clear();

            return null;
        }

        $session?->forget(self::SESSION_KEY);
        $fallback = CompanyMembership::query()->usable()->with('company')
            ->where('user_id', $user->id)
            ->where('kind', CompanyMembership::KIND_MEMBER)
            ->orderByDesc('last_active_at')->orderBy('id')
            ->first();

        return $fallback !== null ? $this->activate($fallback, $session, $user) : $this->clear();
    }

    /**
     * Changement explicite de compagnie : contrôle d'appartenance, mémorisation,
     * journalisation, droits et caches rafraîchis immédiatement.
     *
     * @throws AuthorizationException
     */
    public function switch(User $user, Company $company, ?Session $session): CompanyMembership
    {
        $membership = $this->usableMembership($user, $company->id)
            ?? throw new AuthorizationException("Vous n'avez pas accès à cette compagnie.");

        $previous = $this->tenant->id();
        // Pas de régénération de l'identifiant de session ici : l'identité ne change pas, et une
        // régénération déconnecterait les requêtes encore en vol (autres onglets, navigation rapide).
        $this->activate($membership, $session, $user);

        $user->forceFill(['current_company_id' => $company->id])->saveQuietly();
        $membership->forceFill(['last_active_at' => now()])->saveQuietly();
        Cache::forget(self::menuCacheKey($user->id));

        $this->audit->record('company.switched', $user, $company, ['from_company_id' => $previous], $company->id);

        return $membership;
    }

    public function usableMembership(User $user, int $companyId): ?CompanyMembership
    {
        return CompanyMembership::query()->usable()->with('company')
            ->where('user_id', $user->id)->where('company_id', $companyId)
            ->first();
    }

    public function current(): ?CompanyMembership
    {
        return $this->membership;
    }

    public function activate(CompanyMembership $membership, ?Session $session, ?User $user = null): CompanyMembership
    {
        if ($user !== null) {
            $membership->setRelation('user', $user);
        }
        $this->membership = $membership;
        $this->tenant->set($membership->company_id);
        $this->permissions->setPermissionsTeamId($membership->company_id);
        $membership->user->unsetRelation('roles')->unsetRelation('permissions');
        $session?->put(self::SESSION_KEY, $membership->company_id);

        return $membership;
    }

    public function clear(): null
    {
        $this->membership = null;
        $this->tenant->forget();
        $this->permissions->setPermissionsTeamId(null);

        return null;
    }

    public static function menuCacheKey(int $userId): string
    {
        return "navigation:user:{$userId}";
    }
}
