<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Validation et normalisation des numéros internationaux (libphonenumber).
 * Stockage : E.164 (+22670123456). Affichage : format international.
 */
final class PhoneNumbers
{
    private const LABELS = [
        'BF' => 'Burkina Faso', 'ML' => 'Mali', 'NE' => 'Niger', 'BJ' => 'Bénin', 'TG' => 'Togo',
        'CI' => "Côte d'Ivoire", 'SN' => 'Sénégal', 'FR' => 'France',
    ];

    private PhoneNumberUtil $util;

    public function __construct()
    {
        $this->util = PhoneNumberUtil::getInstance();
    }

    /**
     * Retourne le numéro E.164 s'il est valide pour un pays pris en charge, sinon null.
     */
    public function normalize(?string $input, ?string $country = null): ?string
    {
        $input = trim((string) $input);

        if ($input === '' || ! preg_match('/^[+0-9\s().-]{6,25}$/', $input)) {
            return null;
        }

        $country = strtoupper($country ?? (string) config('identity.default_phone_country'));

        try {
            $number = $this->util->parse($input, $country);
        } catch (NumberParseException) {
            return null;
        }

        if (! $this->util->isValidNumber($number)) {
            return null;
        }

        $region = $this->util->getRegionCodeForNumber($number);

        if (! in_array($region, $this->supportedCountries(), true)) {
            return null;
        }

        return $this->util->format($number, PhoneNumberFormat::E164);
    }

    /**
     * Interprète un identifiant de connexion comme numéro (avec ou sans indicatif).
     */
    public function normalizeIdentifier(string $identifier): ?string
    {
        if (str_contains($identifier, '@')) {
            return null;
        }

        return $this->normalize($identifier);
    }

    public function display(?string $e164): ?string
    {
        if ($e164 === null) {
            return null;
        }

        try {
            return $this->util->format($this->util->parse($e164), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }

    /** Masque un numéro pour l'affichage : +226 •• •• 45 67 */
    public function mask(?string $e164): ?string
    {
        if ($e164 === null) {
            return null;
        }

        $digits = substr($e164, -4);

        return substr($e164, 0, 4).' •• •• '.substr($digits, 0, 2).' '.substr($digits, 2);
    }

    /**
     * @return list<string>
     */
    public function supportedCountries(): array
    {
        /** @var list<string> $countries */
        $countries = config('identity.phone_countries', []);

        return $countries;
    }

    /**
     * @return list<array{code: string, label: string, dial_code: string, example: string}>
     */
    public function options(): array
    {
        return array_map(function (string $code): array {
            $example = $this->util->getExampleNumberForType($code, PhoneNumberType::MOBILE);

            return [
                'code' => $code,
                'label' => self::LABELS[$code] ?? $code,
                'dial_code' => '+'.$this->util->getCountryCodeForRegion($code),
                'example' => $example ? $this->util->format($example, PhoneNumberFormat::NATIONAL) : '',
            ];
        }, $this->supportedCountries());
    }
}
