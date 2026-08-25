<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a subscription is cancelled.
 */
class SubscriptionCancelledEvent extends StripeEvent
{
    public function __construct(
        public readonly string $customerId,
        ?string $objectId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'subscriptions',
            operation: 'cancel',
            latencyMs: $latencyMs,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
