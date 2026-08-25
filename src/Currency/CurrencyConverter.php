<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Currency;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;

/**
 * Handles currency conversion between different currencies.
 *
 * Supports fetching exchange rates from an external API or using cached rates.
 * All conversions use precise integer arithmetic to avoid floating-point issues.
 */
class CurrencyConverter
{
    /** @var array<string, float> Exchange rates relative to USD */
    private array $rates = [];

    private \DateTimeImmutable $lastFetched;

    public function __construct(
        private ?LoggerInterface $logger = null,
        private readonly string $apiUrl = 'https://open.er-api.com/v6/latest/USD',
        private readonly int $cacheTtlSeconds = 3600,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
        $this->lastFetched = new \DateTimeImmutable('-1 hour');
    }

    /**
     * Fetch exchange rates from the API.
     *
     * @throws \RuntimeException If the API request fails
     */
    public function fetchRates(): void
    {
        $this->logger->debug('CurrencyConverter: Fetching exchange rates');

        $ch = \curl_init($this->apiUrl);
        \curl_setopt_array($ch, [
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_TIMEOUT => 10,
            \CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        $response = \curl_exec($ch);
        $httpCode = \curl_getinfo($ch, \CURLINFO_HTTP_CODE);
        $error = \curl_error($ch);
        \curl_close($ch);

        if ($error) {
            throw new \RuntimeException("CurrencyConverter: cURL error: {$error}");
        }

        if ($httpCode !== 200) {
            throw new \RuntimeException("CurrencyConverter: API returned HTTP {$httpCode}");
        }

        $data = \json_decode($response, true);
        if ($data === null || !isset($data['rates'])) {
            throw new \RuntimeException('CurrencyConverter: Invalid API response');
        }

        $this->rates = $data['rates'];
        $this->lastFetched = new \DateTimeImmutable();

        $this->logger->info('CurrencyConverter: Exchange rates fetched', [
            'count' => \count($this->rates),
        ]);
    }

    /**
     * Set exchange rates manually (useful for testing or cached rates).
     *
     * @param array<string, float> $rates Exchange rates relative to USD
     */
    public function setRates(array $rates): void
    {
        $this->rates = $rates;
        $this->lastFetched = new \DateTimeImmutable();
    }

    /**
     * Check if rates need to be refreshed.
     */
    public function needsRefresh(): bool
    {
        $age = \time() - $this->lastFetched->getTimestamp();
        return $age > $this->cacheTtlSeconds;
    }

    /**
     * Convert an amount from one currency to another.
     *
     * @param int $amount Amount in smallest currency unit
     * @param Currency $from Source currency
     * @param Currency $to Target currency
     * @return int Converted amount in smallest currency unit of target currency
     * @throws \RuntimeException If rates are not loaded
     */
    public function convert(int $amount, Currency $from, Currency $to): int
    {
        if ($from === $to) {
            return $amount;
        }

        if (empty($this->rates)) {
            throw new \RuntimeException(
                'CurrencyConverter: Exchange rates not loaded. Call fetchRates() first.',
            );
        }

        $fromCode = \strtoupper($from->value);
        $toCode = \strtoupper($to->value);

        if (!isset($this->rates[$fromCode]) || !isset($this->rates[$toCode])) {
            throw new \InvalidArgumentException(
                "CurrencyConverter: Unsupported conversion {$fromCode} → {$toCode}",
            );
        }

        // Convert: amount_in_from_smallest → display → target_smallest
        $fromRate = $this->rates[$fromCode];
        $toRate = $this->rates[$toCode];

        // Step 1: Convert source smallest unit to display amount
        $fromDivisor = \pow(10, $from->decimalPlaces());
        $displayAmount = $amount / $fromDivisor;

        // Step 2: Apply exchange rate (both rates are relative to 1 USD)
        $convertedDisplay = $displayAmount * ($toRate / $fromRate);

        // Step 3: Convert display amount to target smallest unit
        $toDivisor = \pow(10, $to->decimalPlaces());
        return (int) \round($convertedDisplay * $toDivisor);
    }

    /**
     * Convert a Money object to another currency.
     */
    public function convertMoney(Money $money, Currency $to): Money
    {
        return new Money(
            amount: $this->convert($money->amount, $money->currency, $to),
            currency: $to,
        );
    }

    /**
     * Get the exchange rate between two currencies.
     *
     * @return float The exchange rate (how many units of `to` per 1 unit of `from`)
     */
    public function getRate(Currency $from, Currency $to): float
    {
        if ($from === $to) {
            return 1.0;
        }

        if (empty($this->rates)) {
            throw new \RuntimeException('CurrencyConverter: Exchange rates not loaded.');
        }

        $fromCode = \strtoupper($from->value);
        $toCode = \strtoupper($to->value);

        if (!isset($this->rates[$fromCode]) || !isset($this->rates[$toCode])) {
            throw new \InvalidArgumentException(
                "CurrencyConverter: No rate available for {$fromCode} → {$toCode}",
            );
        }

        return $this->rates[$toCode] / $this->rates[$fromCode];
    }

    /**
     * Get the rate relative to USD for a specific currency.
     */
    public function getUsdRate(Currency $currency): float
    {
        if (empty($this->rates)) {
            throw new \RuntimeException('CurrencyConverter: Exchange rates not loaded.');
        }

        $code = \strtoupper($currency->value);

        if (!isset($this->rates[$code])) {
            throw new \InvalidArgumentException(
                "CurrencyConverter: No rate available for {$code}",
            );
        }

        return $this->rates[$code];
    }

    /**
     * Check if a conversion is supported.
     */
    public function isSupported(Currency $from, Currency $to): bool
    {
        if (empty($this->rates)) {
            return false;
        }

        $fromCode = \strtoupper($from->value);
        $toCode = \strtoupper($to->value);

        return isset($this->rates[$fromCode], $this->rates[$toCode]);
    }

    /**
     * Get all loaded rates.
     *
     * @return array<string, float>
     */
    public function getRates(): array
    {
        return $this->rates;
    }
}
