<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

/**
 * Fired when any Stripe API call fails.
 */
class ApiErrorEvent extends StripeEvent
{
    public function __construct(
        public readonly string $errorCode,
        public readonly ?int $httpStatus = null,
        public readonly ?string $requestId = null,
        ?string $objectId = null,
        float $latencyMs = 0.0,
        string $mode = 'test',
    ) {
        parent::__construct(
            resource: 'api',
            operation: 'error',
            latencyMs: $latencyMs,
            success: false,
            objectId: $objectId,
            mode: $mode,
        );
    }
}
