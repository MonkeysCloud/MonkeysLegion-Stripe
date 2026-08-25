<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\Payout;
use MonkeysLegion\Stripe\Interface\PayoutInterface;
use PHPUnit\Framework\TestCase;

class PayoutTest extends TestCase
{
    private Payout $payout;

    protected function setUp(): void
    {
        $this->payout = new Payout([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(Payout::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(PayoutInterface::class, $this->payout);
    }

    public function testCreatePayoutMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'createPayout'));
    }

    public function testRetrievePayoutMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'retrievePayout'));
    }

    public function testUpdatePayoutMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'updatePayout'));
    }

    public function testListPayoutsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'listPayouts'));
    }

    public function testCancelPayoutMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'cancelPayout'));
    }

    public function testReversePayoutMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->payout, 'reversePayout'));
    }

    public function testCreatePayoutWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->payout->createPayout();
    }

    public function testRetrievePayoutWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->payout->retrievePayout('po_test');
    }

    public function testListPayoutsWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->payout->listPayouts();
    }

    public function testCancelPayoutWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->payout->cancelPayout('po_test');
    }

    public function testReversePayoutWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->payout->reversePayout('po_test');
    }
}
