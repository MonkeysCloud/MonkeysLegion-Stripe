<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;

interface BankAccountInterface
{
    public function createBankAccount(string $customerId, array $params = []): \Stripe\BankAccount;

    public function retrieveBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount;

    public function updateBankAccount(string $customerId, string $bankAccountId, array $params): \Stripe\BankAccount;

    public function deleteBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount;

    public function listBankAccounts(string $customerId, array $params = []): Collection;

    public function verifyBankAccount(string $customerId, string $bankAccountId, array $params = []): \Stripe\BankAccount;
}
