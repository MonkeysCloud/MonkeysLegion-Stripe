<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Webhook;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\WebhookEventHandlerInterface;
use MonkeysLegion\Stripe\Enum\WebhookEventTypes;
use Stripe\Event;

/**
 * Routes Stripe webhook events to registered typed handlers.
 */
class WebhookEventDispatcher
{
    /** @var array<string, list<WebhookEventHandlerInterface>> */
    private array $handlers = [];

    public function __construct(
        private ?LoggerInterface $logger = null,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
    }

    /**
     * Register a handler for specific event types.
     *
     * @param WebhookEventHandlerInterface $handler The handler to register
     */
    public function addHandler(WebhookEventHandlerInterface $handler): void
    {
        foreach ($handler->getEventTypes() as $eventType) {
            $this->handlers[$eventType][] = $handler;
        }
    }

    /**
     * Dispatch an event to all registered handlers.
     *
     * @param Event $event The Stripe event to dispatch
     * @return list<mixed> Results from each handler
     */
    public function dispatch(Event $event): array
    {
        $eventType = $event->type;
        $results = [];

        $this->logger->info("WebhookEventDispatcher: Dispatching event", [
            'event_type' => $eventType,
            'event_id' => $event->id,
        ]);

        if (!isset($this->handlers[$eventType])) {
            $this->logger->debug("WebhookEventDispatcher: No handlers registered for event type", [
                'event_type' => $eventType,
            ]);
            return $results;
        }

        foreach ($this->handlers[$eventType] as $handler) {
            $this->logger->debug("WebhookEventDispatcher: Calling handler", [
                'handler' => get_class($handler),
                'event_type' => $eventType,
            ]);

            $results[] = $handler->handle($event);
        }

        return $results;
    }

    /**
     * Check if any handlers are registered for an event type.
     */
    public function hasHandlers(string $eventType): bool
    {
        return !empty($this->handlers[$eventType]);
    }

    /**
     * Get all registered event types.
     *
     * @return list<string>
     */
    public function getRegisteredEventTypes(): array
    {
        return array_keys($this->handlers);
    }

    /**
     * Get all handlers for an event type.
     *
     * @return list<WebhookEventHandlerInterface>
     */
    public function getHandlers(string $eventType): array
    {
        return $this->handlers[$eventType] ?? [];
    }
}
