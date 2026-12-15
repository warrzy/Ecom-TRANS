<?php

declare(strict_types=1);

namespace App\Modules\Audit\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Entrée du journal d'audit. Filtrée par compagnie active (BelongsToTenant) :
 * une compagnie ne voit que son propre journal ; les événements de
 * plateforme (company_id NULL) ne sont lisibles qu'en mode landlord.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $company_id
 * @property int|null $actor_id
 * @property string $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 * @property-read User|null $actor
 */
class AuditLog extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected static function booted(): void
    {
        // Append-only : aucune modification ni suppression applicative.
        static::updating(fn () => throw new LogicException("Le journal d'audit n'est pas modifiable."));
        static::deleting(fn () => throw new LogicException("Le journal d'audit n'est pas supprimable."));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
