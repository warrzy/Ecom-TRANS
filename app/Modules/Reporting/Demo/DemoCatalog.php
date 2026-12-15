<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Demo;

/**
 * Static reference data for the demonstration dashboard. Every name here
 * is fictitious and every value is labelled as demonstration data.
 */
final class DemoCatalog
{
    /**
     * @return list<array{slug: string, name: string, country: string}>
     */
    public static function companies(): array
    {
        return [
            ['slug' => 'sahel-express', 'name' => 'Sahel Express', 'country' => 'BF'],
            ['slug' => 'faso-liaisons', 'name' => 'Faso Liaisons', 'country' => 'BF'],
        ];
    }

    /**
     * @return list<array{slug: string, name: string, city: string}>
     */
    public static function agencies(string $company): array
    {
        return match ($company) {
            'faso-liaisons' => [
                ['slug' => 'ouaga-tampouy', 'name' => 'Gare de Tampouy', 'city' => 'Ouagadougou'],
                ['slug' => 'bobo-sya', 'name' => 'Agence Sya', 'city' => 'Bobo-Dioulasso'],
                ['slug' => 'ouahigouya-centre', 'name' => 'Agence Yatenga', 'city' => 'Ouahigouya'],
            ],
            default => [
                ['slug' => 'ouaga-centrale', 'name' => 'Gare centrale', 'city' => 'Ouagadougou'],
                ['slug' => 'bobo-gare', 'name' => 'Gare routière', 'city' => 'Bobo-Dioulasso'],
                ['slug' => 'koudougou', 'name' => 'Agence Koudougou', 'city' => 'Koudougou'],
                ['slug' => 'banfora', 'name' => 'Agence Banfora', 'city' => 'Banfora'],
            ],
        };
    }

    /**
     * Routes operated from each departure city: [destination, km, fare in XOF].
     *
     * @return array<string, list<array{0: string, 1: int, 2: int}>>
     */
    public static function routes(): array
    {
        return [
            'Ouagadougou' => [
                ['Bobo-Dioulasso', 365, 7500],
                ['Koudougou', 100, 2500],
                ['Ouahigouya', 182, 4000],
                ['Bamako', 890, 20000],
                ['Niamey', 530, 15000],
                ['Lomé', 990, 22000],
                ['Cotonou', 1060, 25000],
                ['Abidjan', 1150, 27500],
            ],
            'Bobo-Dioulasso' => [
                ['Ouagadougou', 365, 7500],
                ['Banfora', 85, 2000],
                ['Bamako', 560, 15000],
                ['Abidjan', 800, 20000],
            ],
            'Koudougou' => [
                ['Ouagadougou', 100, 2500],
                ['Bobo-Dioulasso', 265, 6000],
            ],
            'Banfora' => [
                ['Bobo-Dioulasso', 85, 2000],
                ['Abidjan', 715, 18000],
            ],
            'Ouahigouya' => [
                ['Ouagadougou', 182, 4000],
                ['Bamako', 720, 18000],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function cities(): array
    {
        return ['Ouagadougou', 'Bobo-Dioulasso', 'Koudougou', 'Banfora', 'Ouahigouya', 'Bamako', 'Niamey', 'Lomé', 'Cotonou', 'Abidjan'];
    }
}
