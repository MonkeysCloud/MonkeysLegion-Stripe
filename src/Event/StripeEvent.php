<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Event;

use MonkeysLegion\Events\Event;

/**
 * Base event for all Stripe interactions.
 */
class StripeEvent extends Event
{
    public function __construct(
        public readonly string $resource,
        public readonly string $operation,
        public readonly float $latencyMs = 0.0,
        public readonly bool $success = true,
        public readonly ?string $objectId = null,
        public readonly string $mode = 'test',
    ) {
        parent::__construct();
    }
}
