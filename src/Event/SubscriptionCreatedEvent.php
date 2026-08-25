<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a subscription is created.
 */
class SubscriptionCreatedEvent extends StripeEvent
{
    public function __construct(
        public readonly string $customerId,
        public readonly string $priceId,
        ?string $objectId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'subscriptions',
            operation: 'create',
            latencyMs: $latencyMs,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
