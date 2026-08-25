<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\BankAccountInterface;
use Stripe\Collection;

class BankAccount extends StripeWrapper implements BankAccountInterface
{
    public function createBankAccount(string $customerId, array $params = []): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->createSource($customerId, $params ?: ['object' => 'bank_account']);
        });
    }

    public function retrieveBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->retrieveSource($customerId, $bankAccountId);
        });
    }

    public function updateBankAccount(string $customerId, string $bankAccountId, array $params): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->updateSource($customerId, $bankAccountId, $params);
        });
    }

    public function deleteBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->deleteSource($customerId, $bankAccountId);
        });
    }

    public function listBankAccounts(string $customerId, array $params = []): Collection
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->allSources($customerId, $params ?: null);
        });
    }

    public function verifyBankAccount(string $customerId, string $bankAccountId, array $params = []): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->verifySource($customerId, $bankAccountId, $params);
        });
    }
}
