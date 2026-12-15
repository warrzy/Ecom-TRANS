<?php

declare(strict_types=1);

namespace App\Modules\Core\Support;

use InvalidArgumentException;
use JsonSerializable;

/**
 * Immutable money value. Amounts are stored as integers in the currency's
 * smallest unit. XOF has no subunit, so 1 = 1 FCFA. Never use floats.
 */
final readonly class Money implements JsonSerializable
{
    public function __construct(public int $amount, public string $currency = 'XOF')
    {
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException("Invalid ISO 4217 currency code [{$currency}].");
        }
    }

    public static function xof(int $amount): self
    {
        return new self($amount, 'XOF');
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->amount * $factor, $this->currency);
    }

    /**
     * French formatting with a narrow no-break space as thousands separator:
     * 1250000 XOF => "1 250 000 FCFA".
     */
    public function format(): string
    {
        $symbol = in_array($this->currency, ['XOF', 'XAF'], true) ? 'FCFA' : $this->currency;

        return number_format($this->amount, 0, ',', "\u{202F}")."\u{00A0}".$symbol;
    }

    /**
     * @return array{amount: int, currency: string, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency, 'formatted' => $this->format()];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException("Currency mismatch [{$this->currency}] vs [{$other->currency}].");
        }
    }
}
