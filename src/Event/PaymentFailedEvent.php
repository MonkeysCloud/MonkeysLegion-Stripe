<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a payment intent fails.
 */
class PaymentFailedEvent extends StripeEvent
{
    public function __construct(
        public readonly string $errorCode,
        public readonly ?string $errorMessage = null,
        ?string $objectId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'paymentIntents',
            operation: 'failed',
            latencyMs: $latencyMs,
            success: false,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
