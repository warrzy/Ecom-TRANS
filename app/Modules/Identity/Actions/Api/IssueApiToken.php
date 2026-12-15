<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Api;

use App\Modules\Identity\Actions\Auth\AttemptLogin;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\ApiToken;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Connexion des applications (mobile, caisse, terminal) : jeton Sanctum par
 * appareil, avec expiration. Mêmes règles que le web : message générique,
 * temps constant, verrouillage par identifiant, compte actif, double
 * authentification (jeton de défi chiffré, 5 minutes, usage unique).
 */
final class IssueApiToken
{
    public const CHALLENGE_TTL = 300;

    public function __construct(private readonly AttemptLogin $login, private readonly SecurityLog $log) {}

    /**
     * @param  array{identifier: string, password: string, device_name: string, device_id?: string|null, platform?: string|null}  $input
     * @return array{token?: string, expires_at?: string|null, user?: User, two_factor_required?: bool, challenge_token?: string}
     *
     * @throws ValidationException
     */
    public function attempt(Request $request, array $input): array
    {
        $key = 'api-login:'.sha1(Str::lower(trim($input['identifier']))).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, (int) config('identity.login.max_attempts', 5))) {
            $this->log->record(SecurityEventType::LoginLockout, $this->login->findUser($input['identifier']), ['channel' => 'api']);
            throw ValidationException::withMessages(['identifier' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.']);
        }

        $user = $this->login->findUser($input['identifier']);
        $valid = Hash::check($input['password'], $user !== null ? $user->password : Hash::make(Str::random(40)));

        if ($user === null || ! $valid) {
            RateLimiter::hit($key, (int) config('identity.login.decay_seconds', 60));
            $this->log->record(SecurityEventType::LoginFailed, $user, ['channel' => 'api']);
            throw ValidationException::withMessages(['identifier' => AttemptLogin::GENERIC_ERROR]);
        }
        RateLimiter::clear($key);

        if (! $user->status->canSignIn()) {
            $this->log->record(SecurityEventType::LoginBlocked, $user, ['channel' => 'api', 'status' => $user->status->value]);
            throw ValidationException::withMessages(['identifier' => 'Ce compte ne peut pas se connecter pour le moment.']);
        }

        if ($user->hasTwoFactorEnabled()) {
            $challenge = Crypt::encryptString(json_encode([
                'uid' => $user->id,
                'nonce' => Str::random(32),
                'exp' => now()->addSeconds(self::CHALLENGE_TTL)->timestamp,
                'device' => array_intersect_key($input, array_flip(['device_name', 'device_id', 'platform'])),
            ], JSON_THROW_ON_ERROR));

            return ['two_factor_required' => true, 'challenge_token' => $challenge];
        }

        return $this->issue($request, $user, $input);
    }

    /**
     * @param  array{challenge_token: string, code?: string|null, recovery_code?: string|null}  $input
     * @return array{token: string, expires_at: string|null, user: User}
     *
     * @throws ValidationException
     */
    public function completeChallenge(Request $request, array $input, TwoFactorAuthenticator $twoFactor): array
    {
        $invalid = ValidationException::withMessages(['challenge_token' => 'Défi de double authentification invalide ou expiré. Reconnectez-vous.']);

        try {
            /** @var array{uid: int, nonce: string, exp: int, device: array{device_name: string, device_id?: string|null, platform?: string|null}} $payload */
            $payload = json_decode(Crypt::decryptString($input['challenge_token']), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw $invalid;
        }
        if ($payload['exp'] < now()->timestamp || Cache::has('api-2fa-used:'.$payload['nonce'])) {
            throw $invalid;
        }

        $attemptsKey = 'api-2fa:'.$payload['nonce'];
        if (RateLimiter::tooManyAttempts($attemptsKey, (int) config('identity.two_factor.max_attempts', 5))) {
            throw $invalid;
        }

        $user = User::query()->find($payload['uid']);
        if ($user === null || ! $user->status->canSignIn() || $user->two_factor_secret === null) {
            throw $invalid;
        }

        $ok = ! empty($input['code'])
            ? $twoFactor->verify($user, $user->two_factor_secret, (string) $input['code'])
            : (! empty($input['recovery_code']) && $twoFactor->consumeRecoveryCode($user, (string) $input['recovery_code']));

        if (! $ok) {
            RateLimiter::hit($attemptsKey, self::CHALLENGE_TTL);
            $this->log->record(SecurityEventType::TwoFactorChallengeFailed, $user, ['channel' => 'api']);
            throw ValidationException::withMessages(['code' => 'Code invalide.']);
        }

        Cache::put('api-2fa-used:'.$payload['nonce'], true, self::CHALLENGE_TTL);

        return $this->issue($request, $user, $payload['device']);
    }

    /**
     * @param  array{device_name: string, device_id?: string|null, platform?: string|null}  $device
     * @return array{token: string, expires_at: string|null, user: User}
     */
    private function issue(Request $request, User $user, array $device): array
    {
        $deviceId = $device['device_id'] ?? null;
        if ($deviceId !== null) {
            // Un appareil = un jeton : une reconnexion remplace l'ancien jeton de cet appareil.
            $user->tokens()->where('device_id', $deviceId)->delete();
        }

        $minutes = (int) config('sanctum.expiration');
        $expiresAt = $minutes > 0 ? now()->addMinutes($minutes) : null;
        $new = $user->createToken(Str::limit($device['device_name'], 100, ''), ['*'], $expiresAt);

        /** @var ApiToken $token */
        $token = $new->accessToken;
        $token->forceFill([
            'device_id' => $deviceId,
            'platform' => $device['platform'] ?? null,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ])->save();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->log->record(SecurityEventType::LoginSucceeded, $user, ['channel' => 'api', 'platform' => $device['platform'] ?? null]);

        return ['token' => $new->plainTextToken, 'expires_at' => $expiresAt?->toIso8601String(), 'user' => $user];
    }
}
