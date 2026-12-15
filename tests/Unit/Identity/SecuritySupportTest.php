<?php

declare(strict_types=1);

use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use App\Modules\Identity\Support\UserAgent;

it('strips secret-like keys from security event metadata', function () {
    expect(SecurityLog::sanitize([
        'password' => 'x', 'current_password' => 'x', 'code' => '123456', 'recovery_code' => 'x', 'token' => 'x', 'two_factor_secret' => 'x',
        'channel' => 'email', 'nested' => ['otp' => '1', 'count' => 2],
    ]))->toBe(['channel' => 'email', 'nested' => ['count' => 2]]);
});

it('parses common user agents', function (string $ua, array $expected) {
    expect(UserAgent::parse($ua))->toBe($expected);
})->with([
    'Android Chrome' => ['Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36', ['browser' => 'Chrome', 'platform' => 'Android', 'device' => 'mobile']],
    'iPad Safari' => ['Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/604.1', ['browser' => 'Safari', 'platform' => 'iOS', 'device' => 'tablet']],
    'Windows Edge' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', ['browser' => 'Edge', 'platform' => 'Windows', 'device' => 'desktop']],
    'Unknown' => ['', ['browser' => 'Navigateur inconnu', 'platform' => 'Système inconnu', 'device' => 'desktop']],
]);

it('generates hashed one-time recovery codes', function () {
    $codes = app(TwoFactorAuthenticator::class)->generateRecoveryCodes();

    expect($codes['plain'])->toHaveCount(8)
        ->and($codes['plain'][0])->toMatch('/^[A-Z0-9]{5}-[A-Z0-9]{5}$/')
        ->and($codes['hashed'][0])->toBe(TwoFactorAuthenticator::hashRecoveryCode(strtolower($codes['plain'][0])))
        ->and($codes['hashed'])->not->toContain($codes['plain'][0]);
});
