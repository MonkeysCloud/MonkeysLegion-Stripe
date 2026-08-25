<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Currency;

use MonkeysLegion\Stripe\Currency\Currency;
use PHPUnit\Framework\TestCase;

class CurrencyTest extends TestCase
{
    public function testUsdHasTwoDecimals(): void
    {
        $this->assertSame(2, Currency::USD->decimalPlaces());
    }

    public function testJpyHasZeroDecimals(): void
    {
        $this->assertSame(0, Currency::JPY->decimalPlaces());
    }

    public function testKwdHasThreeDecimals(): void
    {
        $this->assertSame(3, Currency::KWD->decimalPlaces());
    }

    public function testToDisplayConvertsCentsToDollars(): void
    {
        $this->assertSame(10.0, Currency::USD->toDisplay(1000));
        $this->assertSame(0.01, Currency::USD->toDisplay(1));
        $this->assertSame(100.99, Currency::USD->toDisplay(10099));
    }

    public function testToDisplayForZeroDecimalCurrency(): void
    {
        $this->assertSame(1000.0, Currency::JPY->toDisplay(1000));
        $this->assertSame(0.0, Currency::JPY->toDisplay(0));
    }

    public function testToDisplayForThreeDecimalCurrency(): void
    {
        $this->assertSame(1.0, Currency::KWD->toDisplay(1000));
        $this->assertSame(0.001, Currency::KWD->toDisplay(1));
    }

    public function testToAmountConvertsDollarsToCents(): void
    {
        $this->assertSame(1000, Currency::USD->toAmount(10.0));
        $this->assertSame(1, Currency::USD->toAmount(0.01));
        $this->assertSame(10099, Currency::USD->toAmount(100.99));
    }

    public function testToAmountForZeroDecimalCurrency(): void
    {
        $this->assertSame(1000, Currency::JPY->toAmount(1000.0));
    }

    public function testFormatUsd(): void
    {
        $this->assertSame('$10.00', Currency::USD->format(1000));
        $this->assertSame('$0.01', Currency::USD->format(1));
        $this->assertSame('$1,234.56', Currency::USD->format(123456));
    }

    public function testFormatJpy(): void
    {
        $this->assertSame('¥1,000', Currency::JPY->format(1000));
        $this->assertSame('¥0', Currency::JPY->format(0));
    }

    public function testFormatEur(): void
    {
        $this->assertSame('€10.00', Currency::EUR->format(1000));
    }

    public function testSymbol(): void
    {
        $this->assertSame('$', Currency::USD->symbol());
        $this->assertSame('€', Currency::EUR->symbol());
        $this->assertSame('£', Currency::GBP->symbol());
        $this->assertSame('¥', Currency::JPY->symbol());
    }

    public function testIsZeroDecimal(): void
    {
        $this->assertTrue(Currency::JPY->isZeroDecimal());
        $this->assertTrue(Currency::KRW->isZeroDecimal());
        $this->assertFalse(Currency::USD->isZeroDecimal());
        $this->assertFalse(Currency::EUR->isZeroDecimal());
    }

    public function testIsThreeDecimal(): void
    {
        $this->assertTrue(Currency::KWD->isThreeDecimal());
        $this->assertTrue(Currency::BHD->isThreeDecimal());
        $this->assertFalse(Currency::USD->isThreeDecimal());
    }

    public function testSupportedCodesReturnsAllCases(): void
    {
        $codes = Currency::supportedCodes();
        $this->assertContains('usd', $codes);
        $this->assertContains('eur', $codes);
        $this->assertContains('jpy', $codes);
        $this->assertGreaterThan(50, \count($codes));
    }

    public function testRoundTripDisplayToAmount(): void
    {
        foreach ([Currency::USD, Currency::EUR, Currency::GBP, Currency::JPY] as $currency) {
            $amount = 12345;
            $display = $currency->toDisplay($amount);
            $backToAmount = $currency->toAmount($display);
            $this->assertSame($amount, $backToAmount, "Round-trip failed for {$currency->value}");
        }
    }

    public function testFromValueReturnsCorrectCase(): void
    {
        $this->assertSame(Currency::USD, Currency::from('usd'));
        $this->assertSame(Currency::EUR, Currency::from('eur'));
        $this->assertSame(Currency::JPY, Currency::from('jpy'));
    }

    public function testTryFromReturnsNullForUnknown(): void
    {
        $this->assertNull(Currency::tryFrom('xyz'));
    }
}
