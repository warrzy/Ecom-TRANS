<?php

declare(strict_types=1);

it('serves a versioned, never-cached service worker that only caches public resources', function () {
    $response = $this->get('/sw.js')->assertOk()
        ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
        ->assertHeader('Service-Worker-Allowed', '/');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $js = $response->getContent();
    expect($js)->toContain("request.mode === 'navigate'")
        ->toContain('/hors-ligne')
        ->toContain("url.pathname.startsWith('/build/')")
        ->not->toContain('/api/'); // aucune réponse d'API mise en cache
});

it('serves a self-contained offline page without user data', function () {
    $user = identityUser(['first_name' => 'Secret', 'last_name' => 'Personnel']);

    $this->actingAs($user)->get('/hors-ligne')->assertOk()
        ->assertSee('Vous êtes hors connexion')
        ->assertDontSee('Secret Personnel');
});

it('allows the service worker and manifest in the content security policy', function () {
    $csp = $this->get('/')->headers->get('Content-Security-Policy');

    expect($csp)->toContain("worker-src 'self'")->toContain("manifest-src 'self'");
});

it('publishes an installable manifest with maskable icons', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('purpose'))->toContain('maskable')
        ->and(collect($manifest['icons'])->pluck('sizes'))->toContain('192x192', '512x512');
    foreach ($manifest['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }
});
