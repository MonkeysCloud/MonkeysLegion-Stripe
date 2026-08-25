<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a payment intent is created.
 */
class PaymentCreatedEvent extends StripeEvent
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
        ?string $objectId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'paymentIntents',
            operation: 'create',
            latencyMs: $latencyMs,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
