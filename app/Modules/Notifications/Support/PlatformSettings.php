<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Réglages de plateforme stockés chiffrés (APP_KEY) dans platform_settings.
 * Lecture tolérante : base indisponible ou table absente → aucun réglage.
 */
final class PlatformSettings
{
    private const CACHE_KEY = 'platform-settings:encrypted';

    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values  null = supprimer la clé
     */
    public function put(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            if ($value === null) {
                DB::table('platform_settings')->where('key', $key)->delete();

                continue;
            }
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR)), 'updated_by' => $userId, 'updated_at' => now(), 'created_at' => now()],
            );
        }
        $this->cache = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        try {
            // Le cache ne contient que les valeurs chiffrées.
            /** @var array<string, string> $rows */
            $rows = Cache::remember(self::CACHE_KEY, 600, fn (): array => Schema::hasTable('platform_settings')
                ? DB::table('platform_settings')->pluck('value', 'key')->map(fn ($v): string => (string) $v)->all()
                : []);
        } catch (Throwable) {
            return $this->cache = [];
        }

        $values = [];
        foreach ($rows as $key => $encrypted) {
            try {
                $values[(string) $key] = json_decode(Crypt::decryptString((string) $encrypted), true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                // Valeur illisible (clé d'application changée) : ignorée, jamais exposée.
            }
        }

        return $this->cache = $values;
    }
}
