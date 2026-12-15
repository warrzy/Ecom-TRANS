<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('renders the public home page with the launch countries', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('countries', 6)
            ->where('countries.0.code', 'BF')
            ->where('app.name', 'ECOM TRANS')
            ->where('app.currency', 'XOF')
            ->where('app.timezone', 'Africa/Ouagadougou'));
});

it('renders the roadmap with the 30 official loops', function () {
    $this->get('/feuille-de-route')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roadmap/Index')
            ->has('loops', 30)
            ->where('loops.0.id', '00')
            ->where('loops.29.title', 'Déploiement et production')
            ->has('modules.active')
            ->has('modules.planned'));
});
