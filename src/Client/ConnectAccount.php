<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\ConnectAccountInterface;
use Stripe\Account;
use Stripe\Collection;

class ConnectAccount extends StripeWrapper implements ConnectAccountInterface
{
    public function createAccount(array $params = []): Account
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->create($params ?: null);
        }, 'accounts', 'create', $params);
    }

    public function retrieveAccount(string $accountId): Account
    {
        return $this->handle(function () use ($accountId) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->retrieve($accountId);
        }, 'accounts', 'retrieve', ['id' => $accountId]);
    }

    public function updateAccount(string $accountId, array $params): Account
    {
        return $this->handle(function () use ($accountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->update($accountId, $params);
        }, 'accounts', 'update', \array_merge(['id' => $accountId], $params));
    }

    public function deleteAccount(string $accountId): Account
    {
        return $this->handle(function () use ($accountId) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->delete($accountId);
        }, 'accounts', 'delete', ['id' => $accountId]);
    }

    public function listAccounts(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->all($params ?: null);
        }, 'accounts', 'list', $params);
    }

    public function rejectAccount(string $accountId, array $params): Account
    {
        $this->validateRequired($params, ['reason']);

        return $this->handle(function () use ($accountId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->reject($accountId, $params);
        }, 'accounts', 'reject', \array_merge(['id' => $accountId], $params));
    }

    public function createLoginLink(string $accountId): \Stripe\LoginLink
    {
        return $this->handle(function () use ($accountId) {
            $this->ensureStripeClient();

            return $this->stripe->accounts->createLoginLink($accountId);
        }, 'accounts', 'loginLinks', ['id' => $accountId]);
    }
}
