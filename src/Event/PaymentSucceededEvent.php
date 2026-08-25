<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a payment intent succeeds.
 */
class PaymentSucceededEvent extends StripeEvent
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
            operation: 'succeeded',
            latencyMs: $latencyMs,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
