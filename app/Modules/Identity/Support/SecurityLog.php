<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Journal des événements sensibles. Les métadonnées sont filtrées : aucune
 * clé ressemblant à un secret (mot de passe, code, jeton…) n'est conservée.
 */
final class SecurityLog
{
    private const FORBIDDEN = ['password', 'pass', 'code', 'otp', 'token', 'secret', 'recovery', 'totp', 'remember'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(SecurityEventType $type, ?User $user = null, array $meta = []): SecurityEvent
    {
        return SecurityEvent::query()->create([
            'user_id' => $user?->id,
            'type' => $type,
            'ip_address' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 500, ''),
            'meta' => self::sanitize($meta) ?: null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function sanitize(array $meta): array
    {
        $clean = [];

        foreach ($meta as $key => $value) {
            if (Str::contains(Str::lower((string) $key), self::FORBIDDEN)) {
                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }
}
