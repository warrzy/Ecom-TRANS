<?php

declare(strict_types=1);

namespace App\Modules\Companies\Models;

use App\Modules\Identity\Enums\CompanyRole;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rôle Spatie. company_id NULL : rôle système partagé par toutes les
 * compagnies (non modifiable). company_id renseigné : rôle personnalisé
 * propre à une compagnie, nommé techniquement « c{id}_{slug} ».
 *
 * @property int $id
 * @property int|null $company_id
 * @property string $name
 * @property string $guard_name
 * @property string|null $label
 * @property string|null $description
 * @property bool $is_system
 */
class Role extends SpatieRole
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function displayLabel(): string
    {
        return $this->label ?? CompanyRole::tryFrom($this->name)?->label() ?? $this->name;
    }

    public function systemRole(): ?CompanyRole
    {
        return $this->company_id === null ? CompanyRole::tryFrom($this->name) : null;
    }
}
