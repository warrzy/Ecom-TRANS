<?php

declare(strict_types=1);

use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Otp\ArrayOtpChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/*
| Tests Feature : application complète + base PostgreSQL de test (transactions).
| Tests Unit : classes pures, sans démarrage de Laravel sauf besoin explicite.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit', 'Arch');

/*
| Aides partagées pour le module Identity.
*/
function identityUser(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function otpOutbox(): ArrayOtpChannel
{
    /** @var ArrayOtpChannel $channel */
    $channel = app(OtpChannel::class);

    return $channel;
}

function totp(string $secret, int $offset = 0): string
{
    $engine = new Google2FA;

    return $engine->oathTotp($secret, $engine->getTimestamp() + $offset);
}

const TEST_PASSWORD = 'Secret-Passw0rd';

/** Premier message d'erreur de validation en session, quel que soit son format sérialisé. */
function sessionError(string $key): ?string
{
    $errors = session('errors');

    if ($errors instanceof ViewErrorBag) {
        return $errors->first($key) ?: null;
    }

    return $errors['default']['messages'][$key][0] ?? null;
}

/**
 * Le client HTTP de test ne renvoie pas le cookie de session : on le réinjecte
 * pour simuler un même navigateur sur plusieurs requêtes.
 */
function sameBrowser(TestCase $test): TestCase
{
    return $test->withCookie((string) config('session.cookie'), session()->getId());
}
