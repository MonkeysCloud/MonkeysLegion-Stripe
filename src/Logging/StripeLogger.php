<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Logging;

use MonkeysLegion\Logger\LoggerInterface;

/**
 * Structured logger for Stripe API interactions.
 *
 * Wraps the base LoggerInterface and adds Stripe-specific context
 * such as resource type, operation, request ID, and mode.
 *
 * Usage:
 *   $stripeLogger = new StripeLogger($logger);
 *   $stripeLogger->logApiCall('paymentIntents', 'create', ['amount' => 1000]);
 *   $stripeLogger->logApiSuccess('paymentIntents', 'create', 'pi_xxx', 45);
 *   $stripeLogger->logApiError('paymentIntents', 'create', 'card_declined', 120);
 */
class StripeLogger
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Log an outgoing API call before it is made.
     *
     * @param string $resource Stripe resource (e.g., 'paymentIntents', 'customers')
     * @param string $operation Operation name (e.g., 'create', 'retrieve', 'update')
     * @param array<string, mixed> $params Request parameters (sanitized)
     * @param string $mode 'test' or 'live'
     */
    public function logApiCall(string $resource, string $operation, array $params = [], string $mode = 'test'): void
    {
        $this->logger->info("Stripe API call: {$resource}.{$operation}", [
            'stripe' => true,
            'resource' => $resource,
            'operation' => $operation,
            'mode' => $mode,
            'params' => $this->sanitizeParams($params),
            'timestamp' => \microtime(true),
        ]);
    }

    /**
     * Log a successful API response.
     *
     * @param string $resource Stripe resource
     * @param string $operation Operation name
     * @param string|null $objectId The Stripe object ID returned
     * @param float $latencyMs Response latency in milliseconds
     */
    public function logApiSuccess(string $resource, string $operation, ?string $objectId, float $latencyMs): void
    {
        $this->logger->info("Stripe API success: {$resource}.{$operation}", [
            'stripe' => true,
            'resource' => $resource,
            'operation' => $operation,
            'object_id' => $objectId,
            'latency_ms' => \round($latencyMs, 2),
            'status' => 'success',
        ]);
    }

    /**
     * Log a failed API call.
     *
     * @param string $resource Stripe resource
     * @param string $operation Operation name
     * @param string $errorCode Stripe error code (e.g., 'card_declined')
     * @param float $latencyMs Response latency in milliseconds
     * @param int|null $httpStatus HTTP status code
     * @param string|null $requestId Stripe request ID for debugging
     */
    public function logApiError(
        string $resource,
        string $operation,
        string $errorCode,
        float $latencyMs,
        ?int $httpStatus = null,
        ?string $requestId = null,
    ): void {
        $this->logger->error("Stripe API error: {$resource}.{$operation}", [
            'stripe' => true,
            'resource' => $resource,
            'operation' => $operation,
            'error_code' => $errorCode,
            'http_status' => $httpStatus,
            'request_id' => $requestId,
            'latency_ms' => \round($latencyMs, 2),
            'status' => 'error',
        ]);
    }

    /**
     * Log a webhook event received.
     *
     * @param string $eventType Stripe event type (e.g., 'charge.succeeded')
     * @param string|null $eventId Stripe event ID
     * @param string $mode 'test' or 'live'
     */
    public function logWebhookReceived(string $eventType, ?string $eventId, string $mode = 'test'): void
    {
        $this->logger->info("Stripe webhook received: {$eventType}", [
            'stripe' => true,
            'event_type' => $eventType,
            'event_id' => $eventId,
            'mode' => $mode,
            'type' => 'webhook',
        ]);
    }

    /**
     * Log a webhook event that was processed by a handler.
     *
     * @param string $eventType Stripe event type
     * @param string $handlerClass The handler class name
     * @param bool $success Whether the handler succeeded
     * @param float $latencyMs Processing latency in milliseconds
     */
    public function logWebhookProcessed(
        string $eventType,
        string $handlerClass,
        bool $success,
        float $latencyMs,
    ): void {
        $level = $success ? 'info' : 'error';
        $status = $success ? 'success' : 'error';

        $this->logger->{$level}("Stripe webhook processed: {$eventType}", [
            'stripe' => true,
            'event_type' => $eventType,
            'handler' => $handlerClass,
            'status' => $status,
            'latency_ms' => \round($latencyMs, 2),
            'type' => 'webhook',
        ]);
    }

    /**
     * Log an idempotency key event.
     *
     * @param string $key The idempotency key
     * @param string $event 'hit' (key already used), 'set' (key stored), 'expired' (key expired)
     */
    public function logIdempotencyEvent(string $key, string $event): void
    {
        $this->logger->debug("Stripe idempotency: {$event}", [
            'stripe' => true,
            'idempotency_key' => $key,
            'event' => $event,
            'type' => 'idempotency',
        ]);
    }

    /**
     * Get the underlying logger.
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Sanitize parameters to remove sensitive data before logging.
     *
     * Redacts card numbers, CVCs, and API keys.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function sanitizeParams(array $params): array
    {
        $sensitiveKeys = [
            'card', 'cvc', 'cvv', 'account_number', 'routing_number',
            'ssn', 'tax_id', 'secret', 'api_key', 'token',
        ];

        $sanitized = [];
        foreach ($params as $key => $value) {
            $lowerKey = \strtolower($key);

            if (\in_array($lowerKey, $sensitiveKeys, true)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (\is_array($value)) {
                $sanitized[$key] = $this->sanitizeParams($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
