<?php

declare(strict_types=1);

it('reports database and redis health on the versioned API', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJson(['status' => 'ok', 'api_version' => 'v1', 'checks' => ['database' => true, 'redis' => true]])
        ->assertJsonMissingPath('checks.database_host');
});

it('sends baseline security headers', function () {
    $this->get('/api/v1/health')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('returns JSON errors for unknown API routes', function () {
    $this->get('/api/v1/nope')->assertNotFound()->assertJsonStructure(['message']);
});
