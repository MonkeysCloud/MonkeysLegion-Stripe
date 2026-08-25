<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\ConnectApplicationFee;
use MonkeysLegion\Stripe\Interface\ConnectApplicationFeeInterface;
use PHPUnit\Framework\TestCase;

class ConnectApplicationFeeTest extends TestCase
{
    private ConnectApplicationFee $fee;

    protected function setUp(): void
    {
        $this->fee = new ConnectApplicationFee([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(ConnectApplicationFee::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ConnectApplicationFeeInterface::class, $this->fee);
    }

    public function testRetrieveApplicationFeeMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->fee, 'retrieveApplicationFee'));
    }

    public function testListApplicationFeesMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->fee, 'listApplicationFees'));
    }

    public function testRetrieveApplicationFeeWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->fee->retrieveApplicationFee('fee_test');
    }

    public function testListApplicationFeesWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->fee->listApplicationFees();
    }
}
