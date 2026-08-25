<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Webhook;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\WebhookEventHandlerInterface;
use MonkeysLegion\Stripe\Enum\WebhookEventTypes;
use MonkeysLegion\Stripe\Logging\StripeLogger;
use Stripe\Event;

/**
 * Routes Stripe webhook events to registered typed handlers.
 */
class WebhookEventDispatcher
{
    /** @var array<string, list<WebhookEventHandlerInterface>> */
    private array $handlers = [];
    private StripeLogger $stripeLogger;

    public function __construct(
        private ?LoggerInterface $logger = null,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
        $this->stripeLogger = new StripeLogger($this->logger);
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
        $eventType = $event->type ?? '';
        $eventId = $event->id ?? null;
        $results = [];

        if ($eventType !== '') {
            $this->stripeLogger->logWebhookReceived($eventType, $eventId);
        }

        if (!isset($this->handlers[$eventType])) {
            $this->logger->debug("WebhookEventDispatcher: No handlers registered for event type", [
                'event_type' => $eventType,
            ]);
            return $results;
        }

        foreach ($this->handlers[$eventType] as $handler) {
            $handlerClass = get_class($handler);
            $startTime = microtime(true);

            $this->logger->debug("WebhookEventDispatcher: Calling handler", [
                'handler' => $handlerClass,
                'event_type' => $eventType,
            ]);

            try {
                $result = $handler->handle($event);
                $latencyMs = (microtime(true) - $startTime) * 1000;

                $this->stripeLogger->logWebhookProcessed($eventType, $handlerClass, true, $latencyMs);
                $results[] = $result;
            } catch (\Throwable $e) {
                $latencyMs = (microtime(true) - $startTime) * 1000;

                $this->stripeLogger->logWebhookProcessed($eventType, $handlerClass, false, $latencyMs);
                $this->logger->error("WebhookEventDispatcher: Handler failed", [
                    'handler' => $handlerClass,
                    'event_type' => $eventType,
                    'error' => $e->getMessage(),
                ]);

                throw $e;
            }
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
