<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Account;
use Stripe\Collection;

interface ConnectAccountInterface
{
    public function createAccount(array $params = []): Account;

    public function retrieveAccount(string $accountId): Account;

    public function updateAccount(string $accountId, array $params): Account;

    public function deleteAccount(string $accountId): Account;

    public function listAccounts(array $params = []): Collection;

    public function rejectAccount(string $accountId, array $params): Account;

    public function createLoginLink(string $accountId): \Stripe\LoginLink;
}
