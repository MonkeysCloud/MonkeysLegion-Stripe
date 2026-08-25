<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Currency;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Currency\Currency;
use MonkeysLegion\Stripe\Currency\CurrencyConverter;
use MonkeysLegion\Stripe\Currency\Money;
use PHPUnit\Framework\TestCase;

class CurrencyConverterTest extends TestCase
{
    private CurrencyConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new CurrencyConverter(
            $this->createStub(LoggerInterface::class),
        );

        // Set realistic test rates (relative to USD)
        $this->converter->setRates([
            'USD' => 1.0,
            'EUR' => 0.85,
            'GBP' => 0.73,
            'JPY' => 110.0,
            'CAD' => 1.25,
            'AUD' => 1.35,
            'CHF' => 0.92,
        ]);
    }

    public function testSetRatesStoresRates(): void
    {
        $rates = $this->converter->getRates();
        $this->assertSame(1.0, $rates['USD']);
        $this->assertSame(0.85, $rates['EUR']);
    }

    public function testConvertSameCurrencyReturnsSameAmount(): void
    {
        $result = $this->converter->convert(1000, Currency::USD, Currency::USD);
        $this->assertSame(1000, $result);
    }

    public function testConvertUsdToEur(): void
    {
        // $10.00 USD → EUR at 0.85 rate
        $result = $this->converter->convert(1000, Currency::USD, Currency::EUR);
        // 10.00 * 0.85 = 8.50 EUR = 850 cents
        $this->assertSame(850, $result);
    }

    public function testConvertEurToUsd(): void
    {
        // €8.50 EUR → USD at 1/0.85 rate
        $result = $this->converter->convert(850, Currency::EUR, Currency::USD);
        // 8.50 / 0.85 = 10.00 USD = 1000 cents
        $this->assertSame(1000, $result);
    }

    public function testConvertUsdToJpy(): void
    {
        // $10.00 USD → JPY at 110 rate
        $result = $this->converter->convert(1000, Currency::USD, Currency::JPY);
        // 10.00 * 110 = 1100 JPY (zero decimal)
        $this->assertSame(1100, $result);
    }

    public function testConvertJpyToUsd(): void
    {
        // ¥1100 JPY → USD
        $result = $this->converter->convert(1100, Currency::JPY, Currency::USD);
        // 1100 / 110 = 10.00 USD = 1000 cents
        $this->assertSame(1000, $result);
    }

    public function testConvertThrowsIfRatesNotLoaded(): void
    {
        $converter = new CurrencyConverter();
        $this->expectException(\RuntimeException::class);
        $converter->convert(1000, Currency::USD, Currency::EUR);
    }

    public function testConvertThrowsForUnsupportedCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        // XYZ is not in our rates
        $this->converter->setRates(['USD' => 1.0, 'EUR' => 0.85]);
        $this->converter->convert(1000, Currency::USD, Currency::CHF);
    }

    public function testConvertMoney(): void
    {
        $money = new Money(1000, Currency::USD);
        $converted = $this->converter->convertMoney($money, Currency::EUR);

        $this->assertSame(850, $converted->amount);
        $this->assertSame(Currency::EUR, $converted->currency);
    }

    public function testGetRateSameCurrency(): void
    {
        $rate = $this->converter->getRate(Currency::USD, Currency::USD);
        $this->assertSame(1.0, $rate);
    }

    public function testGetRateUsdToEur(): void
    {
        $rate = $this->converter->getRate(Currency::USD, Currency::EUR);
        $this->assertSame(0.85, $rate);
    }

    public function testGetUsdRate(): void
    {
        $rate = $this->converter->getUsdRate(Currency::EUR);
        $this->assertSame(0.85, $rate);

        $rateJpy = $this->converter->getUsdRate(Currency::JPY);
        $this->assertSame(110.0, $rateJpy);
    }

    public function testIsSupported(): void
    {
        $this->assertTrue($this->converter->isSupported(Currency::USD, Currency::EUR));
        $this->assertTrue($this->converter->isSupported(Currency::EUR, Currency::GBP));
        // CHF is in our rates
        $this->assertTrue($this->converter->isSupported(Currency::USD, Currency::CHF));
    }

    public function testNeedsRefreshAfterTtl(): void
    {
        $converter = new CurrencyConverter(
            $this->createStub(LoggerInterface::class),
            cacheTtlSeconds: 3600,
        );
        $converter->setRates(['USD' => 1.0]);
        // Manually backdate the lastFetched
        $reflection = new \ReflectionClass($converter);
        $prop = $reflection->getProperty('lastFetched');
        $prop->setValue($converter, new \DateTimeImmutable('-2 hours'));

        $this->assertTrue($converter->needsRefresh());
    }

    public function testDoesNotNeedRefreshImmediately(): void
    {
        $converter = new CurrencyConverter(
            $this->createStub(LoggerInterface::class),
            cacheTtlSeconds: 3600,
        );
        $converter->setRates(['USD' => 1.0]);

        $this->assertFalse($converter->needsRefresh());
    }
}
