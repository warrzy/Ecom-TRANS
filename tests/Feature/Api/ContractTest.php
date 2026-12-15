<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\CompanyRole;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route as Router;
use Laravel\Sanctum\Sanctum;
use Tests\Support\OpenApiContract;

it('documents every /api/v1 route and only existing ones', function () {
    $routes = collect(Router::getRoutes()->getRoutes())
        ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/v1/'))
        ->flatMap(fn (Route $r) => collect($r->methods())->reject(fn (string $m) => $m === 'HEAD')->map(fn (string $m) => $m.' /'.substr($r->uri(), strlen('api/v1/'))))
        ->map(fn (string $op) => preg_replace('/\{(\w+):\w+\}/', '{$1}', $op))
        ->sort()->values()->all();

    expect($routes)->toBe(OpenApiContract::operations());
});

it('detects responses that break the contract', function () {
    $errors = OpenApiContract::validateResponse('GET', '/company/members', 200, [
        'data' => [['id' => '12', 'name' => 'X', 'status' => 'en vacances']],
        'meta' => ['current_page' => 1],
    ]);

    expect($errors)->toContain('$.links : propriété requise absente')
        ->toContain('$.data[0].id : type integer attendu, string reçu')
        ->toContain('$.data[0].status : valeur hors énumération ("en vacances")')
        ->toContain('$.meta.total : propriété requise absente');
});

it('returns responses that match the documented schemas', function () {
    Notification::fake();
    $company = company('Sahel Express');
    $owner = member($company, CompanyRole::Owner, identityUser(['email' => 'contrat@example.test']));
    $owner->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
    member($company, CompanyRole::Cashier);
    config(['identity.two_factor.required_for_roles' => []]); // contrat seul : 2FA testée ailleurs

    $check = function (string $method, string $path, string $uri, int $status, array $payload = [], array $headers = []) {
        $response = $this->json($method, '/api/v1'.$uri, $payload, $headers)->assertStatus($status);
        $errors = OpenApiContract::validateResponse($method, $path, $status, $response->json());
        expect($errors)->toBe([], "{$method} {$path}");

        return $response;
    };

    $check('GET', '/health', '/health', 200);
    $check('POST', '/auth/token', '/auth/token', 422, []);
    $token = $check('POST', '/auth/token', '/auth/token', 201, ['identifier' => 'contrat@example.test', 'password' => TEST_PASSWORD, 'device_name' => 'Contrat'])->json('data.token');
    $check('POST', '/auth/password/forgot', '/auth/password/forgot', 200, ['identifier' => 'contrat@example.test']);

    Sanctum::actingAs($owner);
    $h = ['X-Company' => $company->uuid];
    $check('GET', '/me', '/me', 200);
    $check('GET', '/me/devices', '/me/devices', 200);
    $check('GET', '/me/sessions', '/me/sessions', 200);
    $check('GET', '/permissions', '/permissions', 200);
    $check('GET', '/companies', '/companies', 200);
    $check('POST', '/companies/{company}/activate', "/companies/{$company->uuid}/activate", 200);
    $check('GET', '/company', '/company', 200, [], $h);
    $members = $check('GET', '/company/members', '/company/members', 200, [], $h);
    $memberId = collect($members->json('data'))->firstWhere('function', 'Guichetier')['id'];
    $check('GET', '/company/members/{member}', "/company/members/{$memberId}", 200, [], $h);
    $check('POST', '/company/members/{member}/status', "/company/members/{$memberId}/status", 200, ['status' => 'suspended', 'reason' => 'Contrat'], $h);
    $invitation = $check('POST', '/company/invitations', '/company/invitations', 201, ['email' => 'invite@example.test', 'role' => 'driver'], $h)->json('data.id');
    $check('GET', '/company/invitations', '/company/invitations', 200, [], $h);
    $check('POST', '/company/invitations/{invitation}/resend', "/company/invitations/{$invitation}/resend", 200, [], $h);
    $check('DELETE', '/company/invitations/{invitation}', "/company/invitations/{$invitation}", 200, [], $h);
    $check('GET', '/company/roles', '/company/roles', 200, [], $h);
    $role = $check('POST', '/company/roles', '/company/roles', 201, ['label' => 'Contrat', 'permissions' => ['boarding.view']], $h)->json('data.id');
    $check('PUT', '/company/roles/{role}', "/company/roles/{$role}", 200, ['label' => 'Contrat', 'permissions' => ['boarding.view']], $h);
    $check('DELETE', '/company/roles/{role}', "/company/roles/{$role}", 200, [], $h);
    $check('GET', '/company/members/{member}', '/company/members/999999', 404, [], $h);
    expect($token)->toBeString();
});
