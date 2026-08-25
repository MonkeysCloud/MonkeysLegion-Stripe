<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\ConnectApplicationFeeInterface;
use Stripe\ApplicationFee;
use Stripe\Collection;

class ConnectApplicationFee extends StripeWrapper implements ConnectApplicationFeeInterface
{
    public function retrieveApplicationFee(string $feeId): ApplicationFee
    {
        return $this->handle(function () use ($feeId) {
            $this->ensureStripeClient();

            return $this->stripe->applicationFees->retrieve($feeId);
        }, 'applicationFees', 'retrieve', ['id' => $feeId]);
    }

    public function listApplicationFees(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->applicationFees->all($params ?: null);
        }, 'applicationFees', 'list', $params);
    }
}
