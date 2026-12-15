<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use App\Modules\Companies\Models\Role;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lectures de l'espace compagnie, toujours bornées à la compagnie active.
 */
final class WorkspaceQueries
{
    public function __construct(private readonly TenantContext $tenant, private readonly PhoneNumbers $phones) {}

    public function companyId(): int
    {
        return $this->tenant->idOrFail();
    }

    /**
     * @throws ModelNotFoundException<CompanyMembership>
     */
    public function membership(int $id): CompanyMembership
    {
        return CompanyMembership::query()->with(['user', 'company'])->where('company_id', $this->companyId())->findOrFail($id);
    }

    /**
     * @throws ModelNotFoundException<CompanyInvitation>
     */
    public function invitation(int $id): CompanyInvitation
    {
        return CompanyInvitation::query()->with('company')->where('company_id', $this->companyId())->findOrFail($id);
    }

    /**
     * Rôle visible par la compagnie : système ou personnalisé de CETTE compagnie.
     *
     * @throws ModelNotFoundException<Role>
     */
    public function role(int $id): Role
    {
        return Role::query()->with('permissions')->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $this->companyId()))->findOrFail($id);
    }

    /**
     * @return Collection<int, Role>
     */
    public function roles(): Collection
    {
        return Role::query()->with('permissions')
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $this->companyId()))
            ->orderByRaw('company_id IS NOT NULL')->orderBy('id')
            ->get();
    }

    /**
     * Nombre de collaborateurs actifs par rôle (system et personnalisés).
     *
     * @return Collection<int, int>
     */
    public function roleCounts(): Collection
    {
        return DB::table('model_has_roles as mr')
            ->join('company_memberships as m', fn ($j) => $j->on('m.user_id', '=', 'mr.model_id')->on('m.company_id', '=', 'mr.company_id'))
            ->where('mr.company_id', $this->companyId())->where('m.status', '!=', 'revoked')
            ->groupBy('mr.role_id')->selectRaw('mr.role_id, count(*) as total')->pluck('total', 'role_id')
            ->map(fn ($c): int => (int) $c);
    }

    /**
     * @param  array{q?: string|null, role?: string|null, status?: string|null, kind?: string|null, sort?: string|null}  $filters
     * @return Builder<CompanyMembership>
     */
    public function members(array $filters): Builder
    {
        $companyId = $this->companyId();

        return CompanyMembership::query()->with('user')
            ->where('company_id', $companyId)
            ->where('kind', $filters['kind'] ?? CompanyMembership::KIND_MEMBER)
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['role'] ?? null, fn (Builder $q, string $role) => $q->whereExists(fn ($sub) => $sub->from('model_has_roles as mr')
                ->join('roles as r', 'r.id', '=', 'mr.role_id')
                ->whereColumn('mr.model_id', 'company_memberships.user_id')->where('mr.company_id', $companyId)
                ->where('mr.model_type', (new User)->getMorphClass())
                ->where(is_numeric($role) ? 'r.id' : 'r.name', $role)))
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $like = '%'.mb_strtolower(trim($term)).'%';
                $digits = preg_replace('/\D+/', '', $term) ?? '';
                $q->whereHas('user', fn (Builder $u) => $u->whereRaw('LOWER(first_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->when(strlen($digits) >= 4, fn (Builder $p) => $p->orWhere('phone', 'like', '%'.$digits.'%')));
            })
            ->when($filters['sort'] ?? null, function (Builder $q, string $sort): void {
                // Tri explicite (API) : name, joined_at, last_active_at ; préfixe « - » = décroissant.
                $desc = str_starts_with($sort, '-');
                $column = ltrim($sort, '-');
                if ($column === 'name') {
                    $q->orderBy(User::query()->select('last_name')->whereColumn('users.id', 'company_memberships.user_id')->limit(1), $desc ? 'desc' : 'asc');
                } else {
                    $q->orderBy($column, $desc ? 'desc' : 'asc');
                }
            }, fn (Builder $q) => $q->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'suspended' THEN 1 ELSE 2 END")->orderByDesc('joined_at'))
            ->orderBy('id');
    }

    /**
     * @param  Collection<int, Role>|null  $roles
     * @return array<string, mixed>
     */
    public function presentMember(CompanyMembership $m, AccessGuard $guard, ?Collection $roles = null): array
    {
        $roles ??= $guard->rolesOf($m->user_id, $m->company_id);

        return [
            'id' => $m->id,
            'user_id' => $m->user->uuid,
            'name' => $m->user->full_name,
            'initials' => mb_strtoupper(mb_substr($m->user->first_name, 0, 1).mb_substr($m->user->last_name, 0, 1)),
            'avatar_url' => $m->user->avatar_url,
            'email' => $m->user->email,
            'phone' => $this->phones->display($m->user->phone),
            'function' => $m->role->label(),
            'roles' => $roles->map(fn (Role $r): array => ['id' => $r->id, 'label' => $r->displayLabel(), 'system' => $r->company_id === null])->values()->all(),
            'status' => $m->status,
            'status_label' => $m->statusEnum()->label(),
            'status_reason' => $m->status_reason,
            'kind' => $m->kind,
            'joined_at' => $m->joined_at?->toIso8601String(),
            'expires_at' => $m->expires_at?->toIso8601String(),
            'last_active_at' => $m->last_active_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function presentInvitation(CompanyInvitation $i): array
    {
        return [
            'id' => $i->id,
            'name' => trim(($i->first_name ?? '').' '.($i->last_name ?? '')) ?: null,
            'email' => $i->email,
            'phone' => $this->phones->display($i->phone),
            'role' => $i->role->label(),
            'state' => $i->state(),
            'expires_at' => $i->expires_at->toIso8601String(),
            'created_at' => $i->created_at?->toIso8601String(),
            'accepted_at' => $i->accepted_at?->toIso8601String(),
            'revoked_at' => $i->revoked_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function presentRole(Role $role, int $members = 0): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'label' => $role->displayLabel(),
            'description' => $role->description,
            'system' => $role->company_id === null,
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'members' => $members,
        ];
    }
}
