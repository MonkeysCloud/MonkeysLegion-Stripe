<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Event\{ApiErrorEvent, StripeEvent};
use MonkeysLegion\Stripe\Logging\StripeLogger;
use MonkeysLegion\Stripe\Logging\StripeMetrics;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

abstract class StripeWrapper
{
    protected ?StripeClient $stripe;
    protected array $stripeClients;
    protected bool $test_mode = true;
    private LoggerInterface $logger;
    protected StripeLogger $stripeLogger;
    protected ?StripeMetrics $metrics;
    protected ?EventDispatcherInterface $eventDispatcher;

    /**
     * @param array<int, StripeClient> $stripeClients
     */
    public function __construct(
        array $stripeClients = [],
        bool $test_mode = true,
        ?LoggerInterface $logger = null,
        ?StripeMetrics $metrics = null,
        ?EventDispatcherInterface $eventDispatcher = null,
    ) {
        $this->stripeClients = $stripeClients;
        $this->setTestMode($test_mode);
        $this->logger = $logger ?? new Logger(handlers: [new NullHandler()]);
        $this->stripeLogger = new StripeLogger($this->logger);
        $this->metrics = $metrics;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
        $this->stripeLogger = new StripeLogger($logger);
    }

    public function setMetrics(?StripeMetrics $metrics): void
    {
        $this->metrics = $metrics;
    }

    public function setEventDispatcher(EventDispatcherInterface $dispatcher): void
    {
        $this->eventDispatcher = $dispatcher;
    }

    public function getStripeClient(): ?StripeClient
    {
        return $this->stripe;
    }

    public function getStripeLogger(): StripeLogger
    {
        return $this->stripeLogger;
    }

    /**
     * Set the test mode for the Stripe client.
     *
     * @param bool $test_mode true for test mode, false for live mode.
     */
    public function setTestMode(bool $test_mode): void
    {
        $this->test_mode = $test_mode;

        // stripeClients[0] = test mode, stripeClients[1] = live mode
        $index = $this->test_mode ? 0 : 1;

        if (isset($this->stripeClients[$index])) {
            $this->stripe = $this->stripeClients[$index];
        } else {
            $this->stripe = null;
        }
    }

    /**
     * Execute a Stripe API call with logging and metrics.
     *
     * @template T
     * @param string $resource Stripe resource name (e.g., 'paymentIntents')
     * @param string $operation Operation name (e.g., 'create', 'retrieve')
     * @param callable(): T $callback
     * @param array<string, mixed> $params Parameters to log (sanitized automatically)
     * @return T
     */
    protected function handle(
        callable $callback,
        string $resource = 'unknown',
        string $operation = 'unknown',
        array $params = [],
    ): mixed {
        $mode = $this->test_mode ? 'test' : 'live';
        $startTime = \microtime(true);

        $this->stripeLogger->logApiCall($resource, $operation, $params, $mode);

        try {
            $result = $callback();
            $latencyMs = (\microtime(true) - $startTime) * 1000;

            $objectId = null;
            if (\is_object($result) && \property_exists($result, 'id')) {
                $objectId = $result->id;
            }

            $this->stripeLogger->logApiSuccess($resource, $operation, $objectId, $latencyMs);

            if ($this->metrics !== null) {
                $this->metrics->record($resource, $operation, $latencyMs, true);
            }

            // Dispatch success event
            if ($this->eventDispatcher !== null) {
                $this->eventDispatcher->dispatch(new StripeEvent(
                    resource: $resource,
                    operation: $operation,
                    latencyMs: $latencyMs,
                    objectId: $objectId,
                    mode: $mode,
                ));
            }

            return $result;
        } catch (ApiErrorException $e) {
            $latencyMs = (\microtime(true) - $startTime) * 1000;

            $this->stripeLogger->logApiError(
                $resource,
                $operation,
                $e->getError()->code ?? 'unknown',
                $latencyMs,
                $e->getError()->httpStatus ?? null,
                $e->getError()->requestId ?? null,
            );

            if ($this->metrics !== null) {
                $this->metrics->record(
                    $resource,
                    $operation,
                    $latencyMs,
                    false,
                    $e->getError()->code ?? null,
                );
            }

            // Dispatch error event
            if ($this->eventDispatcher !== null) {
                $this->eventDispatcher->dispatch(new ApiErrorEvent(
                    errorCode: $e->getError()->code ?? 'unknown',
                    httpStatus: $e->getError()->httpStatus ?? null,
                    requestId: $e->getError()->requestId ?? null,
                    latencyMs: $latencyMs,
                    mode: $mode,
                ));
            }

            throw new RuntimeException('Stripe error: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Validates required parameters.
     *
     * @param array<string, mixed> $params Parameters to validate
     * @param list<string> $required Required parameter names
     * @throws \InvalidArgumentException
     */
    protected function validateRequired(array $params, array $required): void
    {
        foreach ($required as $param) {
            if (empty($params[$param])) {
                throw new \InvalidArgumentException("The '{$param}' parameter is required.");
            }
        }
    }

    /**
     * Validates that at least one of the parameters is set.
     *
     * @param array<string, mixed> $params Parameters to validate
     * @param list<string> $oneOf One of these parameter names must be set
     * @throws \InvalidArgumentException
     */
    protected function validateOneOf(array $params, array $oneOf): void
    {
        foreach ($oneOf as $param) {
            if (!empty($params[$param])) {
                return;
            }
        }
        throw new \InvalidArgumentException('At least one of the following parameters is required: ' . \implode(', ', $oneOf));
    }

    protected function ensureStripeClient(): void
    {
        if (!$this->stripe) {
            throw new \RuntimeException('Stripe client is not initialized.');
        }
    }
}
