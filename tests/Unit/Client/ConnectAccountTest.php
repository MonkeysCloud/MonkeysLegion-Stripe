<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\ConnectAccount;
use MonkeysLegion\Stripe\Interface\ConnectAccountInterface;
use PHPUnit\Framework\TestCase;

class ConnectAccountTest extends TestCase
{
    private ConnectAccount $account;

    protected function setUp(): void
    {
        $this->account = new ConnectAccount([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(ConnectAccount::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ConnectAccountInterface::class, $this->account);
    }

    public function testCreateAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'createAccount'));
    }

    public function testRetrieveAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'retrieveAccount'));
    }

    public function testUpdateAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'updateAccount'));
    }

    public function testDeleteAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'deleteAccount'));
    }

    public function testListAccountsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'listAccounts'));
    }

    public function testRejectAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'rejectAccount'));
    }

    public function testCreateLoginLinkMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->account, 'createLoginLink'));
    }

    public function testCreateAccountWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->account->createAccount();
    }

    public function testRetrieveAccountWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->account->retrieveAccount('acct_test');
    }

    public function testRejectAccountWithoutReasonThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->account->rejectAccount('acct_test', []);
    }

    public function testListAccountsWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->account->listAccounts();
    }

    public function testCreateLoginLinkWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->account->createLoginLink('acct_test');
    }
}
