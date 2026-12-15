<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Models\Role;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lien utilisateur ↔ compagnie (table d'identité transverse : non soumise au
 * scope tenant, toujours interrogée explicitement par utilisateur ou compagnie).
 *
 * « role » est la fonction principale (rôle système le plus élevé) ; les
 * droits effectifs sont l'union des rôles Spatie attribués dans la compagnie.
 * kind = member (collaborateur) ou support (accès temporaire ECOM TOUCH).
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property CompanyRole $role
 * @property string $status
 * @property string $kind
 * @property int|null $invited_by
 * @property Carbon|null $joined_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $suspended_at
 * @property Carbon|null $revoked_at
 * @property string|null $status_reason
 * @property Carbon|null $last_active_at
 * @property Carbon $created_at
 * @property-read Company $company
 * @property-read User $user
 */
class CompanyMembership extends Model
{
    public const KIND_MEMBER = 'member';

    public const KIND_SUPPORT = 'support';

    protected $guarded = [];

    protected static function booted(): void
    {
        // Toute appartenance reçoit au minimum le rôle Spatie de sa fonction principale.
        static::created(fn (CompanyMembership $membership) => $membership->grantPrimaryRole());
    }

    /** Attribue (si absent) le rôle Spatie de la fonction principale dans la compagnie. */
    public function grantPrimaryRole(): void
    {
        $roleId = Role::query()->whereNull('company_id')->where('name', $this->role->value)->value('id');
        if ($roleId !== null) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleId,
                'model_type' => (new User)->getMorphClass(),
                'model_id' => $this->user_id,
                'company_id' => $this->company_id,
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => CompanyRole::class,
            'joined_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    public function statusEnum(): MembershipStatus
    {
        return MembershipStatus::tryFrom($this->status) ?? MembershipStatus::Revoked;
    }

    public function isSupport(): bool
    {
        return $this->kind === self::KIND_SUPPORT;
    }

    /** Appartenance utilisable maintenant : active, non expirée, compagnie active. */
    public function isUsable(): bool
    {
        return $this->status === MembershipStatus::Active->value
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $this->company->isActive();
    }

    /**
     * @param  Builder<CompanyMembership>  $query
     * @return Builder<CompanyMembership>
     */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', MembershipStatus::Active->value)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('company', fn (Builder $q) => $q->where('status', 'active'));
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
