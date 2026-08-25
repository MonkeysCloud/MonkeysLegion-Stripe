<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\ConnectAccountLink;
use MonkeysLegion\Stripe\Interface\ConnectAccountLinkInterface;
use PHPUnit\Framework\TestCase;

class ConnectAccountLinkTest extends TestCase
{
    private ConnectAccountLink $accountLink;

    protected function setUp(): void
    {
        $this->accountLink = new ConnectAccountLink([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(ConnectAccountLink::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ConnectAccountLinkInterface::class, $this->accountLink);
    }

    public function testCreateAccountLinkMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->accountLink, 'createAccountLink'));
    }

    public function testCreateAccountLinkWithoutRequiredParamsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->accountLink->createAccountLink([]);
    }

    public function testCreateAccountLinkWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->accountLink->createAccountLink([
            'account' => 'acct_test',
            'refresh_url' => 'https://example.com/reauth',
            'return_url' => 'https://example.com/return',
            'type' => 'account_onboarding',
        ]);
    }
}
