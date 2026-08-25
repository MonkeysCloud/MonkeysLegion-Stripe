<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\PayoutInterface;
use Stripe\Collection;
use Stripe\Payout as StripePayout;

class Payout extends StripeWrapper implements PayoutInterface
{
    public function createPayout(array $params = []): StripePayout
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->create($params ?: null);
        });
    }

    public function retrievePayout(string $payoutId): StripePayout
    {
        return $this->handle(function () use ($payoutId) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->retrieve($payoutId);
        });
    }

    public function updatePayout(string $payoutId, array $params): StripePayout
    {
        return $this->handle(function () use ($payoutId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->update($payoutId, $params);
        });
    }

    public function listPayouts(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->all($params ?: null);
        });
    }

    public function cancelPayout(string $payoutId, array $params = []): StripePayout
    {
        return $this->handle(function () use ($payoutId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->cancel($payoutId, $params ?: null);
        });
    }

    public function reversePayout(string $payoutId, array $params = []): StripePayout
    {
        return $this->handle(function () use ($payoutId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->payouts->reverse($payoutId, $params ?: null);
        });
    }
}
