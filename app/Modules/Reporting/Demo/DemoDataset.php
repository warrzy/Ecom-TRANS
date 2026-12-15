<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Demo;

use Carbon\CarbonImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Deterministic generator of demonstration operations data.
 *
 * The same (company, agency, day) always yields the same figures, so the
 * dashboard is stable across reloads and testable, while KPIs, charts and
 * tables stay mutually consistent (they derive from the same departures).
 */
final class DemoDataset
{
    private const FLEET_SIZE = ['sahel-express' => 46, 'faso-liaisons' => 31];

    /** @var array<string, list<array{id: string, time: string, departs_at: string, agency: string, agency_name: string, origin: string, destination: string, distance_km: int, fare: int, bus: string, capacity: int, booked: int, status: string}>> */
    private array $dayCache = [];

    public function __construct(
        private readonly string $company,
        private readonly ?string $agency,
        private readonly CarbonImmutable $now,
    ) {}

    /**
     * All departures of a day (filtered by agency when set).
     *
     * @return list<array{id: string, time: string, departs_at: string, agency: string, agency_name: string, origin: string, destination: string, distance_km: int, fare: int, bus: string, capacity: int, booked: int, status: string}>
     */
    public function departures(CarbonImmutable $day): array
    {
        $all = $this->allDepartures($day);

        if ($this->agency === null) {
            return $all;
        }

        return array_values(array_filter($all, fn (array $d): bool => $d['agency'] === $this->agency));
    }

    /**
     * @return array{trips: int, tickets: int, revenue: int, fill_rate: float, buses_available: int, fleet_size: int, parcels_in_transit: int, tickets_delta: float, revenue_delta: float}
     */
    public function kpis(): array
    {
        $today = $this->departures($this->now->startOfDay());
        $yesterday = $this->departures($this->now->subDay()->startOfDay());

        $tickets = array_sum(array_column($today, 'booked'));
        $capacity = array_sum(array_column($today, 'capacity'));
        $revenue = $this->revenue($today);

        $fleet = self::FLEET_SIZE[$this->company] ?? 30;
        $onRoad = count(array_filter($today, fn (array $d): bool => in_array($d['status'], ['parti', 'en_retard'], true)));
        $maintenance = $this->rng('fleet')->getInt(2, 5);

        return [
            'trips' => count($today),
            'tickets' => $tickets,
            'revenue' => $revenue,
            'fill_rate' => $capacity > 0 ? round($tickets / $capacity * 100, 1) : 0.0,
            'buses_available' => max(0, $fleet - $onRoad - $maintenance),
            'fleet_size' => $fleet,
            'parcels_in_transit' => $this->parcelsInTransit(),
            'tickets_delta' => $this->delta($tickets, array_sum(array_column($yesterday, 'booked'))),
            'revenue_delta' => $this->delta($revenue, $this->revenue($yesterday)),
        ];
    }

    /**
     * Upcoming departures (not yet left), soonest first, over a rolling 24 h
     * window: in the evening, tomorrow's first departures follow (« Demain »).
     *
     * @return list<array<string, mixed>>
     */
    public function upcoming(int $limit = 50): array
    {
        $tomorrow = array_map(
            fn (array $d): array => ['time' => 'Demain '.$d['time']] + $d,
            array_filter(
                $this->departures($this->now->addDay()->startOfDay()),
                fn (array $d): bool => CarbonImmutable::parse($d['departs_at'])->lessThan($this->now->addDay()),
            ),
        );

        $upcoming = array_filter(
            [...$this->departures($this->now->startOfDay()), ...$tomorrow],
            fn (array $d): bool => in_array($d['status'], ['programme', 'embarquement'], true),
        );

        return array_slice(array_values($upcoming), 0, $limit);
    }

    /**
     * Revenue and tickets for each of the last N days (today included).
     *
     * @return list<array{date: string, revenue: int, tickets: int}>
     */
    public function salesTrend(int $days = 14): array
    {
        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $this->now->subDays($i)->startOfDay();
            $departures = $this->departures($day);
            $series[] = [
                'date' => $day->toDateString(),
                'revenue' => $this->revenue($departures),
                'tickets' => array_sum(array_column($departures, 'booked')),
            ];
        }

        return $series;
    }

    /**
     * Today's revenue split by agency (all agencies of the company).
     *
     * @return list<array{agency: string, name: string, city: string, revenue: int, tickets: int}>
     */
    public function salesByAgency(): array
    {
        $all = $this->allDepartures($this->now->startOfDay());
        $rows = [];

        foreach (DemoCatalog::agencies($this->company) as $agency) {
            $own = array_filter($all, fn (array $d): bool => $d['agency'] === $agency['slug']);
            $rows[] = [
                'agency' => $agency['slug'],
                'name' => $agency['name'],
                'city' => $agency['city'],
                'revenue' => $this->revenue($own),
                'tickets' => array_sum(array_column($own, 'booked')),
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        return $rows;
    }

    /**
     * Busiest routes over the last 7 days by tickets sold.
     *
     * @return list<array{route: string, origin: string, destination: string, tickets: int, trips: int, fill_rate: float}>
     */
    public function topRoutes(int $limit = 5): array
    {
        $agg = [];

        for ($i = 0; $i < 7; $i++) {
            foreach ($this->departures($this->now->subDays($i)->startOfDay()) as $d) {
                $route = $d['origin'].' → '.$d['destination'];
                $agg[$route] ??= ['route' => $route, 'origin' => $d['origin'], 'destination' => $d['destination'], 'tickets' => 0, 'trips' => 0, 'capacity' => 0];
                $agg[$route]['tickets'] += $d['booked'];
                $agg[$route]['capacity'] += $d['capacity'];
                $agg[$route]['trips']++;
            }
        }

        $rows = array_map(fn (array $r): array => [
            'route' => $r['route'],
            'origin' => $r['origin'],
            'destination' => $r['destination'],
            'tickets' => $r['tickets'],
            'trips' => $r['trips'],
            'fill_rate' => $r['capacity'] > 0 ? round($r['tickets'] / $r['capacity'] * 100, 1) : 0.0,
        ], array_values($agg));

        usort($rows, fn (array $a, array $b): int => $b['tickets'] <=> $a['tickets']);

        return array_slice($rows, 0, $limit);
    }

    /**
     * Recent operational events derived from today's departures.
     *
     * @return list<array{id: string, type: string, title: string, description: string, at: string}>
     */
    public function activities(int $limit = 8): array
    {
        $rng = $this->rng('activities');
        $departures = $this->departures($this->now->startOfDay());
        $events = [];
        $operators = ['Orange Money', 'Moov Money', 'Wave', 'Espèces', 'Carte bancaire'];

        foreach ($departures as $i => $d) {
            $at = CarbonImmutable::parse($d['departs_at']);

            if ($at->greaterThan($this->now)) {
                $soldAt = $this->now->subMinutes($rng->getInt(2, 240));
                $events[] = ['type' => 'ticket', 'title' => 'Billets vendus', 'description' => sprintf('%d billet(s) %s → %s · %s', $rng->getInt(1, 4), $d['origin'], $d['destination'], $operators[$rng->getInt(0, 4)]), 'at' => $soldAt];
            } else {
                $events[] = ['type' => 'departure', 'title' => $d['status'] === 'en_retard' ? 'Départ retardé' : 'Bus parti', 'description' => sprintf('%s · %s → %s · %d/%d places', $d['bus'], $d['origin'], $d['destination'], $d['booked'], $d['capacity']), 'at' => $at];
            }

            if ($i % 4 === 0) {
                $events[] = ['type' => 'parcel', 'title' => 'Colis enregistré', 'description' => sprintf('Colis %s pour %s · %s kg', strtoupper(substr(md5($d['id']), 0, 6)), $d['destination'], $rng->getInt(1, 35)), 'at' => $this->now->subMinutes($rng->getInt(5, 300))];
            }
        }

        $events = array_filter($events, fn (array $e): bool => $e['at']->lessThanOrEqualTo($this->now));
        usort($events, fn (array $a, array $b): int => $b['at'] <=> $a['at']);

        $rows = [];

        foreach (array_slice($events, 0, $limit) as $i => $e) {
            $rows[] = [
                'id' => 'act-'.$i,
                'type' => $e['type'],
                'title' => $e['title'],
                'description' => $e['description'],
                'at' => $e['at']->toIso8601String(),
            ];
        }

        return $rows;
    }

    /**
     * Every departure of the day for the whole company (memoized).
     *
     * @return list<array{id: string, time: string, departs_at: string, agency: string, agency_name: string, origin: string, destination: string, distance_km: int, fare: int, bus: string, capacity: int, booked: int, status: string}>
     */
    private function allDepartures(CarbonImmutable $day): array
    {
        return $this->dayCache[$day->toDateString()] ??= $this->generateDay($day);
    }

    /**
     * @return list<array{id: string, time: string, departs_at: string, agency: string, agency_name: string, origin: string, destination: string, distance_km: int, fare: int, bus: string, capacity: int, booked: int, status: string}>
     */
    private function generateDay(CarbonImmutable $day): array
    {
        $rng = $this->rng('day:'.$day->toDateString());
        $routes = DemoCatalog::routes();
        $weekdayBoost = in_array($day->dayOfWeekIso, [5, 7], true) ? 1.15 : 1.0; // Friday & Sunday peaks
        $departures = [];

        foreach (DemoCatalog::agencies($this->company) as $agency) {
            $agencyRoutes = $routes[$agency['city']] ?? [];
            $count = $agency['city'] === 'Ouagadougou' ? $rng->getInt(8, 11) : $rng->getInt(3, 5);

            for ($i = 0; $i < $count; $i++) {
                [$destination, $km, $fare] = $agencyRoutes[$rng->getInt(0, count($agencyRoutes) - 1)];
                $departsAt = $day->setTime($rng->getInt(5, 21), [0, 15, 30, 45][$rng->getInt(0, 3)]);
                $capacity = $km > 500 ? 70 : [50, 70][$rng->getInt(0, 1)];
                $booked = min($capacity, (int) round($capacity * ($rng->getInt(52, 97) / 100) * $weekdayBoost));

                $departures[] = [
                    'id' => sprintf('%s-%s-%02d', $agency['slug'], $day->format('Ymd'), $i),
                    'time' => $departsAt->format('H:i'),
                    'departs_at' => $departsAt->toIso8601String(),
                    'agency' => $agency['slug'],
                    'agency_name' => $agency['name'],
                    'origin' => $agency['city'],
                    'destination' => $destination,
                    'distance_km' => $km,
                    'fare' => $fare,
                    'bus' => sprintf('11 %s %04d', ['GN', 'HP', 'KK', 'LM'][$rng->getInt(0, 3)], $rng->getInt(1000, 9999)),
                    'capacity' => $capacity,
                    'booked' => $booked,
                    'status' => $this->statusFor($departsAt, $rng),
                ];
            }
        }

        usort($departures, fn (array $a, array $b): int => strcmp($a['departs_at'], $b['departs_at']) ?: strcmp($a['id'], $b['id']));

        return $departures;
    }

    private function parcelsInTransit(): int
    {
        $total = (new Randomizer(new Mt19937(crc32($this->company.'|parcels|'.$this->now->toDateString()))))->getInt(40, 160);

        return $this->agency === null ? $total : intdiv($total, count(DemoCatalog::agencies($this->company)));
    }

    private function statusFor(CarbonImmutable $departsAt, Randomizer $rng): string
    {
        $minutes = $this->now->diffInMinutes($departsAt, false);
        $late = $rng->getInt(1, 10) === 1;

        return match (true) {
            $minutes > 45 => 'programme',
            $minutes > 0 => 'embarquement',
            $late && $minutes > -30 => 'en_retard',
            default => 'parti',
        };
    }

    /**
     * @param  array<int, array{booked: int, fare: int}>  $departures
     */
    private function revenue(array $departures): int
    {
        return array_sum(array_map(fn (array $d): int => $d['booked'] * $d['fare'], $departures));
    }

    private function delta(int|float $current, int|float $previous): float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : 0.0;
    }

    private function rng(string $salt): Randomizer
    {
        $seed = crc32($this->company.'|'.($this->agency ?? '*').'|'.$this->now->toDateString().'|'.$salt);

        if (str_starts_with($salt, 'day:')) {
            // Day schedules must not depend on the agency filter nor on "now".
            $seed = crc32($this->company.'|'.$salt);
        }

        return new Randomizer(new Mt19937($seed));
    }
}
