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
        }, 'customers.sources', 'create', \array_merge(['customer' => $customerId], $params));
    }

    public function retrieveBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->retrieveSource($customerId, $bankAccountId);
        }, 'customers.sources', 'retrieve', ['customer' => $customerId, 'id' => $bankAccountId]);
    }

    public function updateBankAccount(string $customerId, string $bankAccountId, array $params): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->updateSource($customerId, $bankAccountId, $params);
        }, 'customers.sources', 'update', \array_merge(['customer' => $customerId, 'id' => $bankAccountId], $params));
    }

    public function deleteBankAccount(string $customerId, string $bankAccountId): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->deleteSource($customerId, $bankAccountId);
        }, 'customers.sources', 'delete', ['customer' => $customerId, 'id' => $bankAccountId]);
    }

    public function listBankAccounts(string $customerId, array $params = []): Collection
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->allSources($customerId, $params ?: null);
        }, 'customers.sources', 'list', \array_merge(['customer' => $customerId], $params));
    }

    public function verifyBankAccount(string $customerId, string $bankAccountId, array $params = []): \Stripe\BankAccount
    {
        return $this->handle(function () use ($customerId, $bankAccountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->verifySource($customerId, $bankAccountId, $params);
        }, 'customers.sources', 'verify', \array_merge(['customer' => $customerId, 'id' => $bankAccountId], $params));
    }
}
