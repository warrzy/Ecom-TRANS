<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Enums\CompanyRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lien utilisateur ↔ compagnie (table d'identité transverse : non soumise au
 * scope tenant, toujours interrogée explicitement par utilisateur ou compagnie).
 *
 * @property int $id
 * @property int $company_id
 * @property int $user_id
 * @property CompanyRole $role
 * @property string $status
 * @property int|null $invited_by
 * @property Carbon|null $joined_at
 * @property-read Company $company
 */
class CompanyMembership extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => CompanyRole::class, 'joined_at' => 'datetime'];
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
