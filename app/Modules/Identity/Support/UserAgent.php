<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

/**
 * Analyse légère d'un User-Agent (navigateur, système, type d'appareil),
 * suffisante pour l'affichage des sessions.
 */
final class UserAgent
{
    /**
     * @return array{browser: string, platform: string, device: string}
     */
    public static function parse(?string $ua): array
    {
        $ua = (string) $ua;

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navigateur inconnu',
        };

        $platform = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Système inconnu',
        };

        $device = match (true) {
            str_contains($ua, 'iPad') || (str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile')) || str_contains($ua, 'Tablet') => 'tablet',
            str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone') => 'mobile',
            default => 'desktop',
        };

        return ['browser' => $browser, 'platform' => $platform, 'device' => $device];
    }
}
