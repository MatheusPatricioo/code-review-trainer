<?php

declare(strict_types=1);

namespace App\Shared;

use InvalidArgumentException;

/**
 * An amount in integer cents with its currency. All money arithmetic goes through here.
 */
final readonly class Money
{
    private function __construct(
        public int $cents,
        public string $currency,
    ) {}

    public static function ofCents(int $cents, string $currency = 'BRL'): self
    {
        return new self($cents, strtoupper($currency));
    }

    public static function zero(string $currency = 'BRL'): self
    {
        return new self(0, strtoupper($currency));
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function times(int $quantity): self
    {
        return new self($this->cents * $quantity, $this->currency);
    }

    /**
     * A percentage of the amount, rounded half up to the cent (e.g. 10 for a 10% discount).
     */
    public function percent(int $percentage): self
    {
        return new self(intdiv($this->cents * $percentage + 50, 100), $this->currency);
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function isGreaterThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->cents > $other->cents;
    }

    public function format(): string
    {
        return sprintf('%s %s', $this->currency, number_format($this->cents / 100, 2, ',', '.'));
    }

    private function assertSameCurrency(self $other): void
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException("Cannot mix {$this->currency} and {$other->currency}.");
        }
    }
}
