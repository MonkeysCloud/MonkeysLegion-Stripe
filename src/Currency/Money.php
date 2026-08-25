<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Currency;

/**
 * Immutable value object representing a monetary amount in a specific currency.
 *
 * All amounts are stored in the smallest currency unit (e.g., cents for USD).
 * This avoids floating-point precision issues with monetary calculations.
 */
final class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly Currency $currency,
    ) {
    }

    /**
     * Create Money from a display amount (e.g., 10.00 USD).
     */
    public static function fromDisplay(float $amount, Currency $currency): self
    {
        return new self(
            amount: $currency->toAmount($amount),
            currency: $currency,
        );
    }

    /**
     * Create Money from a Stripe API amount (already in smallest unit).
     */
    public static function fromStripeAmount(int $amount, string $currencyCode): self
    {
        $currency = Currency::tryFrom(\strtolower($currencyCode));
        if ($currency === null) {
            throw new \InvalidArgumentException("Unsupported currency: {$currencyCode}");
        }

        return new self($amount, $currency);
    }

    /**
     * Zero amount in the given currency.
     */
    public static function zero(Currency $currency): self
    {
        return new self(0, $currency);
    }

    /**
     * Get the display amount (e.g., 10.00).
     */
    public function toDisplay(): float
    {
        return $this->currency->toDisplay($this->amount);
    }

    /**
     * Format with symbol (e.g., "$10.00").
     */
    public function format(): string
    {
        return $this->currency->format($this->amount);
    }

    /**
     * Add another Money amount (must be same currency).
     */
    public function add(self $other): self
    {
        $this->sameCurrency($other);

        return new self(
            amount: $this->amount + $other->amount,
            currency: $this->currency,
        );
    }

    /**
     * Subtract another Money amount (must be same currency).
     */
    public function subtract(self $other): self
    {
        $this->sameCurrency($other);

        return new self(
            amount: $this->amount - $other->amount,
            currency: $this->currency,
        );
    }

    /**
     * Multiply the amount by a factor.
     */
    public function multiply(float $factor): self
    {
        return new self(
            amount: (int) \round($this->amount * $factor),
            currency: $this->currency,
        );
    }

    /**
     * Check if this amount is zero.
     */
    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    /**
     * Check if this amount is positive.
     */
    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    /**
     * Check if this amount is negative.
     */
    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    /**
     * Check if two Money objects are equal (same amount and currency).
     */
    public function equals(self $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency === $other->currency;
    }

    /**
     * Check if this amount is greater than another (same currency).
     */
    public function greaterThan(self $other): bool
    {
        $this->sameCurrency($other);
        return $this->amount > $other->amount;
    }

    /**
     * Check if this amount is less than another (same currency).
     */
    public function lessThan(self $other): bool
    {
        $this->sameCurrency($other);
        return $this->amount < $other->amount;
    }

    /**
     * Get the absolute value.
     */
    public function abs(): self
    {
        return new self(
            amount: \abs($this->amount),
            currency: $this->currency,
        );
    }

    /**
     * Get the negated value.
     */
    public function negate(): self
    {
        return new self(
            amount: -$this->amount,
            currency: $this->currency,
        );
    }

    /**
     * Convert to array for JSON serialization.
     *
     * @return array{amount: int, currency: string, display: float, formatted: string}
     */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'display' => $this->toDisplay(),
            'formatted' => $this->format(),
        ];
    }

    /**
     * Create from array (e.g., from Stripe API response).
     *
     * @param array{amount?: int, currency?: string} $data
     */
    public static function fromArray(array $data): self
    {
        $amount = $data['amount'] ?? 0;
        $currency = $data['currency'] ?? 'usd';

        return self::fromStripeAmount((int) $amount, $currency);
    }

    private function sameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException(
                "Cannot operate on different currencies: {$this->currency->value} vs {$other->currency->value}",
            );
        }
    }
}
