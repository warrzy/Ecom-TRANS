<?php

declare(strict_types=1);

namespace App\Modules\Core\Enums;

/**
 * Countries supported by ECOM TRANS. Add a case to extend coverage;
 * every country carries its currency, timezone and dialing code.
 */
enum Country: string
{
    case BurkinaFaso = 'BF';
    case Mali = 'ML';
    case Niger = 'NE';
    case Benin = 'BJ';
    case Togo = 'TG';
    case IvoryCoast = 'CI';

    public function label(): string
    {
        return match ($this) {
            self::BurkinaFaso => 'Burkina Faso',
            self::Mali => 'Mali',
            self::Niger => 'Niger',
            self::Benin => 'Bénin',
            self::Togo => 'Togo',
            self::IvoryCoast => "Côte d'Ivoire",
        };
    }

    public function currency(): string
    {
        // All six launch countries belong to the UEMOA zone (franc CFA BCEAO).
        return 'XOF';
    }

    public function timezone(): string
    {
        return match ($this) {
            self::BurkinaFaso => 'Africa/Ouagadougou',
            self::Mali => 'Africa/Bamako',
            self::Niger => 'Africa/Niamey',
            self::Benin => 'Africa/Porto-Novo',
            self::Togo => 'Africa/Lome',
            self::IvoryCoast => 'Africa/Abidjan',
        };
    }

    public function dialCode(): string
    {
        return match ($this) {
            self::BurkinaFaso => '+226',
            self::Mali => '+223',
            self::Niger => '+227',
            self::Benin => '+229',
            self::Togo => '+228',
            self::IvoryCoast => '+225',
        };
    }

    /**
     * @return list<array{code: string, label: string, currency: string, timezone: string, dial_code: string}>
     */
    public static function options(): array
    {
        return array_map(static fn (self $c): array => [
            'code' => $c->value,
            'label' => $c->label(),
            'currency' => $c->currency(),
            'timezone' => $c->timezone(),
            'dial_code' => $c->dialCode(),
        ], self::cases());
    }
}
