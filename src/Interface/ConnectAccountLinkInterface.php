<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\AccountLink;

interface ConnectAccountLinkInterface
{
    public function createAccountLink(array $params): AccountLink;
}
