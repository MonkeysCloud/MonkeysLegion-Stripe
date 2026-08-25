<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\ConnectTransfer;
use MonkeysLegion\Stripe\Interface\ConnectTransferInterface;
use PHPUnit\Framework\TestCase;

class ConnectTransferTest extends TestCase
{
    private ConnectTransfer $transfer;

    protected function setUp(): void
    {
        $this->transfer = new ConnectTransfer([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(ConnectTransfer::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ConnectTransferInterface::class, $this->transfer);
    }

    public function testCreateTransferMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->transfer, 'createTransfer'));
    }

    public function testRetrieveTransferMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->transfer, 'retrieveTransfer'));
    }

    public function testUpdateTransferMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->transfer, 'updateTransfer'));
    }

    public function testListTransfersMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->transfer, 'listTransfers'));
    }

    public function testCreateTransferWithoutRequiredParamsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->transfer->createTransfer([]);
    }

    public function testCreateTransferWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->transfer->createTransfer(['amount' => 1000, 'currency' => 'usd']);
    }

    public function testRetrieveTransferWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->transfer->retrieveTransfer('tr_test');
    }

    public function testListTransfersWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->transfer->listTransfers();
    }
}
