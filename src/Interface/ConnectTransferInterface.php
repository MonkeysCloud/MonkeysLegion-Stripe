<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\Transfer;

interface ConnectTransferInterface
{
    public function createTransfer(array $params): Transfer;

    public function retrieveTransfer(string $transferId): Transfer;

    public function updateTransfer(string $transferId, array $params): Transfer;

    public function listTransfers(array $params = []): Collection;
}
