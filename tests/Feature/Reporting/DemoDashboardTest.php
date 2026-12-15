<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('renders the demonstration dashboard flagged as demo data', function () {
    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/Index')
            ->where('demo.is_demo', true)
            ->where('demo.filters.company', 'sahel-express')
            ->where('demo.filters.agency', null)
            ->has('demo.agencies', 4)
            ->has('kpis', fn (Assert $kpis) => $kpis
                ->whereType('trips', 'integer')
                ->whereType('tickets', 'integer')
                ->whereType('revenue', 'integer')
                ->has('fill_rate')->has('buses_available')->has('fleet_size')
                ->has('parcels_in_transit')->has('tickets_delta')->has('revenue_delta'))
            ->has('departures')
            ->has('activities')
            ->missing('salesTrend')
            ->loadDeferredProps('charts', fn (Assert $reload) => $reload
                ->has('salesTrend', 14)
                ->has('salesByAgency', 4)
                ->has('topRoutes', 5)));
});

it('filters by company and agency', function () {
    $this->get('/dashboard?company=faso-liaisons&agency=bobo-sya')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('demo.filters.company', 'faso-liaisons')
            ->where('demo.filters.agency', 'bobo-sya')
            ->has('demo.agencies', 3));
});

it('rejects an agency that does not belong to the company', function () {
    $this->get('/dashboard?company=faso-liaisons&agency=banfora')
        ->assertRedirect()
        ->assertSessionHasErrors(['agency' => 'Cette agence n\'appartient pas à la compagnie sélectionnée.']);
});

it('rejects an unknown company', function () {
    $this->get('/dashboard?company=inconnue')->assertSessionHasErrors('company');
});

it('does not exist when demo mode is disabled', function () {
    config(['ecomtrans.demo.enabled' => false]);

    $this->get('/dashboard')->assertNotFound();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('app.demo', false));
});
