<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when a Stripe webhook is received.
 */
class WebhookReceivedEvent extends StripeEvent
{
    public function __construct(
        public readonly string $eventType,
        public readonly ?string $eventId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'webhooks',
            operation: 'receive',
            latencyMs: $latencyMs,
            objectId: $eventId,
            mode: $mode,
        );
    }
}
