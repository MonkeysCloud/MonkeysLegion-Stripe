<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\ApplicationFee;
use Stripe\Collection;

interface ConnectApplicationFeeInterface
{
    public function retrieveApplicationFee(string $feeId): ApplicationFee;

    public function listApplicationFees(array $params = []): Collection;
}
