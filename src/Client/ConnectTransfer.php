<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\ConnectTransferInterface;
use Stripe\Collection;
use Stripe\Transfer;

class ConnectTransfer extends StripeWrapper implements ConnectTransferInterface
{
    public function createTransfer(array $params): Transfer
    {
        $this->validateRequired($params, ['amount', 'currency']);

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->transfers->create($params);
        }, 'transfers', 'create', $params);
    }

    public function retrieveTransfer(string $transferId): Transfer
    {
        return $this->handle(function () use ($transferId) {
            $this->ensureStripeClient();

            return $this->stripe->transfers->retrieve($transferId);
        }, 'transfers', 'retrieve', ['id' => $transferId]);
    }

    public function updateTransfer(string $transferId, array $params): Transfer
    {
        return $this->handle(function () use ($transferId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->transfers->update($transferId, $params);
        }, 'transfers', 'update', \array_merge(['id' => $transferId], $params));
    }

    public function listTransfers(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->transfers->all($params ?: null);
        }, 'transfers', 'list', $params);
    }
}
