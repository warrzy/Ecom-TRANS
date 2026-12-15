<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Jeton d'API Sanctum rattaché à un appareil. Seule l'empreinte SHA-256 du
 * jeton est stockée (Sanctum) ; le jeton en clair n'est montré qu'une fois.
 *
 * @property int $id
 * @property string $name
 * @property string|null $device_id
 * @property string|null $platform
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 */
class ApiToken extends PersonalAccessToken
{
    protected $table = 'personal_access_tokens';
}
