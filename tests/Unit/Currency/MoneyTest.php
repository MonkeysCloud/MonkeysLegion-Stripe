<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Currency;

use MonkeysLegion\Stripe\Currency\Currency;
use MonkeysLegion\Stripe\Currency\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function testCreateFromAmount(): void
    {
        $money = new Money(1000, Currency::USD);

        $this->assertSame(1000, $money->amount);
        $this->assertSame(Currency::USD, $money->currency);
    }

    public function testFromDisplay(): void
    {
        $money = Money::fromDisplay(10.0, Currency::USD);

        $this->assertSame(1000, $money->amount);
        $this->assertSame(Currency::USD, $money->currency);
    }

    public function testFromStripeAmount(): void
    {
        $money = Money::fromStripeAmount(1000, 'usd');

        $this->assertSame(1000, $money->amount);
        $this->assertSame(Currency::USD, $money->currency);
    }

    public function testFromStripeAmountThrowsForUnsupportedCurrency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::fromStripeAmount(1000, 'xyz');
    }

    public function testZero(): void
    {
        $money = Money::zero(Currency::USD);

        $this->assertSame(0, $money->amount);
        $this->assertTrue($money->isZero());
    }

    public function testToDisplay(): void
    {
        $money = new Money(1000, Currency::USD);
        $this->assertSame(10.0, $money->toDisplay());

        $moneyJpy = new Money(1000, Currency::JPY);
        $this->assertSame(1000.0, $moneyJpy->toDisplay());
    }

    public function testFormat(): void
    {
        $money = new Money(1000, Currency::USD);
        $this->assertSame('$10.00', $money->format());

        $moneyEur = new Money(1500, Currency::EUR);
        $this->assertSame('€15.00', $moneyEur->format());

        $moneyJpy = new Money(1000, Currency::JPY);
        $this->assertSame('¥1,000', $moneyJpy->format());
    }

    public function testAdd(): void
    {
        $a = new Money(1000, Currency::USD);
        $b = new Money(500, Currency::USD);
        $result = $a->add($b);

        $this->assertSame(1500, $result->amount);
        $this->assertSame(Currency::USD, $result->currency);
    }

    public function testSubtract(): void
    {
        $a = new Money(1000, Currency::USD);
        $b = new Money(300, Currency::USD);
        $result = $a->subtract($b);

        $this->assertSame(700, $result->amount);
    }

    public function testMultiply(): void
    {
        $money = new Money(1000, Currency::USD);
        $result = $money->multiply(1.5);

        $this->assertSame(1500, $result->amount);
    }

    public function testIsZero(): void
    {
        $this->assertTrue(Money::zero(Currency::USD)->isZero());
        $this->assertFalse(new Money(100, Currency::USD)->isZero());
    }

    public function testIsPositive(): void
    {
        $this->assertTrue(new Money(100, Currency::USD)->isPositive());
        $this->assertFalse(new Money(-100, Currency::USD)->isPositive());
        $this->assertFalse(Money::zero(Currency::USD)->isPositive());
    }

    public function testIsNegative(): void
    {
        $this->assertTrue(new Money(-100, Currency::USD)->isNegative());
        $this->assertFalse(new Money(100, Currency::USD)->isNegative());
    }

    public function testEquals(): void
    {
        $a = new Money(1000, Currency::USD);
        $b = new Money(1000, Currency::USD);
        $c = new Money(1000, Currency::EUR);
        $d = new Money(500, Currency::USD);

        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($c));
        $this->assertFalse($a->equals($d));
    }

    public function testGreaterThan(): void
    {
        $a = new Money(1000, Currency::USD);
        $b = new Money(500, Currency::USD);

        $this->assertTrue($a->greaterThan($b));
        $this->assertFalse($b->greaterThan($a));
        $this->assertFalse($a->greaterThan(new Money(1000, Currency::USD)));
    }

    public function testLessThan(): void
    {
        $a = new Money(500, Currency::USD);
        $b = new Money(1000, Currency::USD);

        $this->assertTrue($a->lessThan($b));
        $this->assertFalse($b->lessThan($a));
    }

    public function testDifferentCurrencyThrowsOnAdd(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money(1000, Currency::USD)->add(new Money(500, Currency::EUR));
    }

    public function testDifferentCurrencyThrowsOnSubtract(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money(1000, Currency::USD)->subtract(new Money(500, Currency::EUR));
    }

    public function testAbs(): void
    {
        $money = new Money(-500, Currency::USD);
        $this->assertSame(500, $money->abs()->amount);
    }

    public function testNegate(): void
    {
        $money = new Money(500, Currency::USD);
        $this->assertSame(-500, $money->negate()->amount);
    }

    public function testToArray(): void
    {
        $money = new Money(1000, Currency::USD);
        $array = $money->toArray();

        $this->assertSame(1000, $array['amount']);
        $this->assertSame('usd', $array['currency']);
        $this->assertSame(10.0, $array['display']);
        $this->assertSame('$10.00', $array['formatted']);
    }

    public function testFromArray(): void
    {
        $money = Money::fromArray(['amount' => 1000, 'currency' => 'usd']);

        $this->assertSame(1000, $money->amount);
        $this->assertSame(Currency::USD, $money->currency);
    }

    public function testFromArrayDefaults(): void
    {
        $money = Money::fromArray([]);

        $this->assertSame(0, $money->amount);
        $this->assertSame(Currency::USD, $money->currency);
    }
}
