<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\Payout;

interface PayoutInterface
{
    public function createPayout(array $params = []): Payout;

    public function retrievePayout(string $payoutId): Payout;

    public function updatePayout(string $payoutId, array $params): Payout;

    public function listPayouts(array $params = []): Collection;

    public function cancelPayout(string $payoutId, array $params = []): Payout;

    public function reversePayout(string $payoutId, array $params = []): Payout;
}
