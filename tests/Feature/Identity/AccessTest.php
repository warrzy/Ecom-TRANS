<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\AccountType;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

it('redirects guests away from every private page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect('/connexion');
})->with([
    ['GET', '/espace'], ['GET', '/compte/profil'], ['PUT', '/compte/profil'], ['GET', '/compte/securite'], ['GET', '/compte/sessions'],
    ['POST', '/compte/sessions/toutes'], ['POST', '/compte/securite/double-authentification'], ['GET', '/email/verification'],
]);

it('redirects authenticated users away from guest pages', function (string $uri) {
    $this->actingAs(identityUser())->get($uri)->assertRedirect('/espace');
})->with(['/connexion', '/inscription', '/inscription/compagnie', '/mot-de-passe/oublie']);

it('restricts areas by account type', function () {
    Route::middleware(['web', 'auth', 'account.type:traveler'])->get('/_test/voyageur', fn () => 'ok');
    Route::middleware(['web', 'auth', 'account.type:platform_admin'])->get('/_test/admin', fn () => 'ok');

    $traveler = identityUser();
    $this->actingAs($traveler)->get('/_test/voyageur')->assertOk();
    $this->get('/_test/admin')->assertForbidden();

    $admin = identityUser(['account_type' => AccountType::PlatformAdmin]);
    $admin->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
    $this->actingAs($admin)->get('/_test/admin')->assertOk();
});

it('sends a nonce-based Content-Security-Policy on pages', function () {
    $response = $this->get('/connexion');
    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]{32}'/")
        ->not->toContain("'unsafe-eval'");
});

it('protects every state-changing web route with CSRF verification', function () {
    // Laravel désactive la vérification CSRF pendant les tests : on vérifie donc
    // que chaque route POST/PUT/DELETE passe par le groupe « web » qui l'inclut.
    $web = app(Kernel::class)->getMiddlewareGroups()['web'];
    expect($web)->toContain(PreventRequestForgery::class);

    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
        ->reject(fn ($r) => str_starts_with($r->uri(), 'api/') || str_starts_with($r->uri(), '_'))
        ->reject(fn ($r) => in_array(PreventRequestForgery::class, app('router')->gatherRouteMiddleware($r), true))
        ->map(fn ($r) => $r->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

it('shares only public fields of the authenticated user', function () {
    $user = identityUser();
    $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['abc']])->save();

    $this->actingAs($user)->get('/compte/profil')->assertInertia(fn ($p) => $p
        ->where('auth.user.full_name', $user->full_name)
        ->missing('auth.user.password')
        ->missing('auth.user.two_factor_secret')
        ->missing('auth.user.remember_token')
        ->missing('auth.user.two_factor_recovery_codes'));
});

it('keeps the demonstration dashboard public but separate from private data', function () {
    $this->get('/demo')->assertOk()->assertInertia(fn ($p) => $p->where('auth.user', null)->where('demo.is_demo', true));
});
