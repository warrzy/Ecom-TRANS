<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Session d'un appareil. L'identifiant de session Laravel n'est jamais
 * stocké en clair : seule son empreinte SHA-256 est conservée.
 *
 * @property string $id
 * @property int $user_id
 * @property string $session_hash
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $browser
 * @property string|null $platform
 * @property string|null $device
 * @property bool $remember
 * @property Carbon $last_activity_at
 * @property Carbon|null $revoked_at
 * @property Carbon $created_at
 */
class UserSession extends Model
{
    use HasUuids;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['remember' => 'boolean', 'last_activity_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public static function hashOf(string $sessionId): string
    {
        return hash('sha256', $sessionId);
    }
}
