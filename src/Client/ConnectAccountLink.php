<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\ConnectAccountLinkInterface;
use Stripe\AccountLink;

class ConnectAccountLink extends StripeWrapper implements ConnectAccountLinkInterface
{
    public function createAccountLink(array $params): AccountLink
    {
        $this->validateRequired($params, ['account', 'refresh_url', 'return_url', 'type']);

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->accountLinks->create($params);
        }, 'accountLinks', 'create', $params);
    }
}
