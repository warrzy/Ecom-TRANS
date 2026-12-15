<?php

declare(strict_types=1);

use App\Modules\Reporting\Demo\DemoCatalog;
use App\Modules\Reporting\Demo\DemoDataset;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->now = CarbonImmutable::parse('2026-12-15 10:00:00', 'Africa/Ouagadougou');
});

it('is deterministic for the same company, agency and day', function () {
    $a = new DemoDataset('sahel-express', null, $this->now);
    $b = new DemoDataset('sahel-express', null, $this->now);

    expect($a->kpis())->toBe($b->kpis())
        ->and($a->salesTrend())->toBe($b->salesTrend())
        ->and($a->upcoming())->toBe($b->upcoming());
});

it('keeps KPIs consistent with departures and charts', function () {
    $data = new DemoDataset('sahel-express', null, $this->now);
    $kpis = $data->kpis();
    $today = $data->departures($this->now->startOfDay());
    $trend = $data->salesTrend(14);

    expect($kpis['trips'])->toBe(count($today))
        ->and($kpis['tickets'])->toBe(array_sum(array_column($today, 'booked')))
        ->and($kpis['fill_rate'])->toBeGreaterThan(0)->toBeLessThanOrEqual(100)
        ->and($trend)->toHaveCount(14)
        ->and(end($trend)['revenue'])->toBe($kpis['revenue'])
        ->and(array_sum(array_column($data->salesByAgency(), 'revenue')))->toBe($kpis['revenue'])
        ->and($kpis['buses_available'])->toBeLessThanOrEqual($kpis['fleet_size']);
});

it('filters every indicator by agency', function () {
    $all = new DemoDataset('sahel-express', null, $this->now);
    $agency = new DemoDataset('sahel-express', 'banfora', $this->now);

    expect($agency->kpis()['revenue'])->toBeLessThan($all->kpis()['revenue'])
        ->and(collect($agency->departures($this->now->startOfDay()))->pluck('agency')->unique()->all())->toBe(['banfora']);
});

it('lists only upcoming departures, soonest first', function () {
    $upcoming = (new DemoDataset('sahel-express', null, $this->now))->upcoming();

    expect($upcoming)->not->toBeEmpty();
    foreach ($upcoming as $departure) {
        expect(CarbonImmutable::parse($departure['departs_at'])->greaterThan($this->now))->toBeTrue()
            ->and($departure['status'])->toBeIn(['programme', 'embarquement']);
    }
    expect(array_column($upcoming, 'departs_at'))->toBe(collect($upcoming)->pluck('departs_at')->sort()->values()->all());
});

it('never dates activities in the future', function () {
    foreach ((new DemoDataset('sahel-express', null, $this->now))->activities() as $activity) {
        expect(CarbonImmutable::parse($activity['at'])->lessThanOrEqualTo($this->now))->toBeTrue();
    }
});

it('only uses the demonstration cities', function () {
    $cities = DemoCatalog::cities();
    foreach ((new DemoDataset('faso-liaisons', null, $this->now))->departures($this->now->startOfDay()) as $d) {
        expect($d['origin'])->toBeIn($cities)->and($d['destination'])->toBeIn($cities);
    }
});

it('keeps upcoming departures in the evening by rolling over to tomorrow', function () {
    $evening = CarbonImmutable::parse('2026-12-15 23:30', 'Africa/Ouagadougou');
    $upcoming = (new DemoDataset('sahel-express', null, $evening))->upcoming();

    expect($upcoming)->not->toBeEmpty()
        ->and($upcoming[0]['time'])->toStartWith('Demain ')
        ->and(CarbonImmutable::parse($upcoming[0]['departs_at'])->greaterThan($evening))->toBeTrue();
});
