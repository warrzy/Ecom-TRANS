<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\ApiToken;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->user = identityUser(['email' => 'awa@example.test']);
});

function tokenFor(string $identifier, array $extra = []): TestResponse
{
    return test()->postJson('/api/v1/auth/token', $extra + ['identifier' => $identifier, 'password' => TEST_PASSWORD, 'device_name' => 'Pixel 7']);
}

it('issues a device token with an expiry and the public profile', function () {
    $deviceId = (string) Str::uuid();
    $response = tokenFor('awa@example.test', ['device_id' => $deviceId, 'platform' => 'android'])->assertCreated()
        ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at', 'user' => ['id', 'full_name', 'email', 'account_type', 'two_factor_enabled']]])
        ->assertJsonMissingPath('data.user.password')
        ->assertJsonPath('data.token_type', 'Bearer');

    $token = ApiToken::query()->sole();
    expect($token->device_id)->toBe($deviceId)->and($token->platform)->toBe('android')
        ->and($token->expires_at?->isAfter(now()->addDays(29)))->toBeTrue()
        ->and($token->token)->not->toContain(explode('|', $response->json('data.token'))[1]); // seule l'empreinte est stockée

    // Même appareil : le nouveau jeton remplace l'ancien.
    tokenFor('awa@example.test', ['device_id' => $deviceId])->assertCreated();
    expect(ApiToken::query()->count())->toBe(1);
});

it('answers with a generic message and locks out repeated failures', function () {
    $this->postJson('/api/v1/auth/token', ['identifier' => 'awa@example.test', 'password' => 'faux', 'device_name' => 'x'])
        ->assertUnprocessable()->assertJsonPath('code', 'validation_failed')
        ->assertJsonPath('errors.identifier.0', 'Ces identifiants ne correspondent à aucun compte actif.');
    $this->postJson('/api/v1/auth/token', ['identifier' => 'inconnu@example.test', 'password' => 'faux', 'device_name' => 'x'])
        ->assertJsonPath('errors.identifier.0', 'Ces identifiants ne correspondent à aucun compte actif.');

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/token', ['identifier' => 'awa@example.test', 'password' => 'faux', 'device_name' => 'x']);
    }
    tokenFor('awa@example.test')->assertUnprocessable()->assertJsonPath('errors.identifier.0', fn (string $m) => str_starts_with($m, 'Trop de tentatives'));
});

it('requires the second factor through a single-use challenge', function () {
    $this->user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    $challenge = tokenFor('awa@example.test')->assertStatus(202)->assertJsonPath('data.two_factor_required', true)->json('data.challenge_token');
    expect(ApiToken::query()->count())->toBe(0);

    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $challenge, 'code' => '000000'])->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $challenge, 'code' => totp('JBSWY3DPEHPK3PXP')])->assertCreated()->assertJsonStructure(['data' => ['token']]);
    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $challenge, 'code' => totp('JBSWY3DPEHPK3PXP', 30)])->assertUnprocessable()->assertJsonValidationErrors('challenge_token');
    $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => 'falsifié', 'code' => '123456'])->assertJsonValidationErrors('challenge_token');
});

it('refuses inactive accounts and revokes their tokens', function () {
    $token = tokenFor('awa@example.test')->json('data.token');
    $this->user->forceFill(['status' => UserStatus::Suspended])->save();

    $this->withToken($token)->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('code', 'account_inactive');
    expect(ApiToken::query()->count())->toBe(0);
    tokenFor('awa@example.test')->assertUnprocessable();
});

it('exposes the profile, devices and sessions, and revokes devices', function () {
    $first = tokenFor('awa@example.test', ['device_name' => 'Caisse Android'])->json('data.token');
    $second = tokenFor('awa@example.test', ['device_name' => 'iPhone'])->json('data.token');

    $this->withToken($first)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'awa@example.test');
    $devices = $this->withToken($first)->getJson('/api/v1/me/devices')->assertOk()->assertJsonCount(2, 'data')->json('data');
    expect(collect($devices)->firstWhere('current', true)['name'])->toBe('Caisse Android')
        ->and(json_encode($devices))->not->toContain('token');

    $iphone = collect($devices)->firstWhere('name', 'iPhone')['id'];
    $this->withToken($first)->deleteJson("/api/v1/me/devices/{$iphone}")->assertOk();
    app('auth')->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');

    $this->withToken($first)->getJson('/api/v1/me/sessions')->assertOk()->assertJsonStructure(['data']);
    $this->withToken($first)->patchJson('/api/v1/me', ['first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.test', 'locale' => 'fr', 'timezone' => 'Africa/Ouagadougou'])
        ->assertOk()->assertJsonPath('data.last_name', 'Ouédraogo');
});

it('expires tokens and logs out the current device', function () {
    $token = tokenFor('awa@example.test')->json('data.token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();

    $token = tokenFor('awa@example.test')->json('data.token');
    $this->travel(31)->days();
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('registers travelers and answers password resets neutrally', function () {
    $this->postJson('/api/v1/auth/register', [
        'first_name' => 'Ibrahim', 'last_name' => 'Kaboré', 'email' => 'ibrahim@example.test', 'country_code' => 'BF',
        'password' => 'Kanaga-Dogon-2026', 'password_confirmation' => 'Kanaga-Dogon-2026', 'terms' => true,
    ])->assertCreated()->assertJsonPath('data.user.account_type', 'traveler');

    $known = $this->postJson('/api/v1/auth/password/forgot', ['identifier' => 'awa@example.test'])->assertOk()->json('data.message');
    $unknown = $this->postJson('/api/v1/auth/password/forgot', ['identifier' => 'personne@example.test'])->assertOk()->json('data.message');
    expect($known)->toBe($unknown);
});

it('uses the standard error envelope', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized()->assertExactJson(['message' => 'Authentification requise.', 'code' => 'unauthenticated']);
    $this->getJson('/api/v1/inexistant')->assertNotFound()->assertJsonPath('code', 'not_found');
    $this->postJson('/api/v1/auth/token', [])->assertUnprocessable()->assertJsonStructure(['message', 'code', 'errors' => ['identifier', 'password', 'device_name']]);
});

it('allows Capacitor origins on the API without credentials, and refuses others', function () {
    $this->call('OPTIONS', '/api/v1/auth/token', [], [], [], [
        'HTTP_ORIGIN' => 'capacitor://localhost', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST', 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,x-company',
    ])->assertHeader('Access-Control-Allow-Origin', 'capacitor://localhost')->assertHeaderMissing('Access-Control-Allow-Credentials');

    $this->call('OPTIONS', '/api/v1/auth/token', [], [], [], ['HTTP_ORIGIN' => 'https://pirate.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST'])
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});
