<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\BankAccount;
use MonkeysLegion\Stripe\Interface\BankAccountInterface;
use PHPUnit\Framework\TestCase;

class BankAccountTest extends TestCase
{
    private BankAccount $bankAccount;

    protected function setUp(): void
    {
        $this->bankAccount = new BankAccount([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(BankAccount::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(BankAccountInterface::class, $this->bankAccount);
    }

    public function testCreateBankAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'createBankAccount'));
    }

    public function testRetrieveBankAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'retrieveBankAccount'));
    }

    public function testUpdateBankAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'updateBankAccount'));
    }

    public function testDeleteBankAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'deleteBankAccount'));
    }

    public function testListBankAccountsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'listBankAccounts'));
    }

    public function testVerifyBankAccountMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->bankAccount, 'verifyBankAccount'));
    }

    public function testCreateBankAccountWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->bankAccount->createBankAccount('cus_test', ['object' => 'bank_account']);
    }

    public function testRetrieveBankAccountWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->bankAccount->retrieveBankAccount('cus_test', 'ba_test');
    }

    public function testListBankAccountsWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->bankAccount->listBankAccounts('cus_test');
    }
}
