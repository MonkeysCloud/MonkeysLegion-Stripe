<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use RuntimeException;

abstract class StripeWrapper
{
    protected ?StripeClient $stripe;
    protected array $stripeClients;
    protected bool $test_mode = true;
    private LoggerInterface $logger;

    /**
     * @param array<int, StripeClient> $stripeClients
     */
    public function __construct(array $stripeClients = [], bool $test_mode = true, ?LoggerInterface $logger = null)
    {
        $this->stripeClients = $stripeClients;
        $this->setTestMode($test_mode);
        $this->logger = $logger ?? new Logger(handlers: [new NullHandler()]);
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    public function getStripeClient(): ?StripeClient
    {
        return $this->stripe;
    }

    /**
     * Set the test mode for the Stripe client.
     *
     * @param bool $test_mode true for test mode, false for live mode.
     */
    public function setTestMode(bool $test_mode): void
    {
        $this->test_mode = $test_mode;

        // Only set $stripe if a client exists for this mode
        if (isset($this->stripeClients[(int)$this->test_mode])) {
            $this->stripe = $this->stripeClients[(int)$this->test_mode];
        } else {
            $this->stripe = null;
        }
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    protected function handle(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ApiErrorException $e) {
            $this->logger->error("Stripe API error: " . $e->getMessage(), [
                'code' => $e->getCode(),
                'type' => $e->getError()->type ?? null,
                'param' => $e->getError()->param ?? null,
                'request_id' => $e->getError()->requestId ?? null,
            ]);
            throw new RuntimeException("Stripe error: " . $e->getMessage(), $e->getCode(), $e);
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
        throw new \InvalidArgumentException("At least one of the following parameters is required: " . implode(', ', $oneOf));
    }

    protected function ensureStripeClient(): void
    {
        if (!$this->stripe) {
            throw new \RuntimeException("Stripe client is not initialized.");
        }
    }
}
