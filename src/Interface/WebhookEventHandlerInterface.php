<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Event;

interface WebhookEventHandlerInterface
{
    /**
     * Get the event types this handler processes.
     *
     * @return list<string>
     */
    public function getEventTypes(): array;

    /**
     * Handle a webhook event.
     *
     * @param Event $event The Stripe event object
     * @return mixed The result of the handler
     */
    public function handle(Event $event): mixed;
}
