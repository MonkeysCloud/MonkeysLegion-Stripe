<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Webhook;

use MonkeysLegion\DI\Contracts\ContainerInterface;
use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Mlc\Config as MlcConfig;
use MonkeysLegion\Stripe\Controller\Controller;
use MonkeysLegion\Stripe\Enum\Stages;
use MonkeysLegion\Stripe\Exceptions\EventAlreadyProcessedException;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\RateLimitException;
use Stripe\Exception\SignatureVerificationException;

class WebhookController extends Controller
{
    private int $timeout = 60;
    private int $retries = 3;
    private int $backoff = 60;
    private Stages $stage;
    private int $maxPayloadSize = 131072; // 128 KB

    /**
     * WebhookController constructor.
     *
     * @param WebhookMiddleware $webhookMiddleware Middleware for handling webhook verification
     * @param MemoryIdempotencyStore $idempotencyStore Store for idempotency checks
     * @param ContainerInterface $c Service container for dependency injection
     * @param LoggerInterface|null $logger PSR-3 logger
     */
    public function __construct(
        private WebhookMiddleware $webhookMiddleware,
        private MemoryIdempotencyStore $idempotencyStore,
        ContainerInterface $c,
        private ?LoggerInterface $logger = null,
    ) {
        // Set the app stage
        $this->stage = $this->webhookMiddleware->getStage();

        // Default to null logger
        $this->logger ??= new Logger(handlers: [new NullHandler()]);

        // Read configuration from MLC
        /** @var MlcConfig $mlc */
        $mlc = $c->get(MlcConfig::class);

        $this->timeout = $mlc->getInt('stripe.timeout', 60);
        $this->retries = $mlc->getInt('stripe.webhook_retries', 3);
        $this->backoff = $mlc->getInt('stripe.backoff', 60);
        $this->maxPayloadSize = $mlc->getInt('stripe.max_payload_size', 131072);
    }

    /**
     * Set the stage for this controller
     */
    public function setStage(Stages $stage): void
    {
        $this->stage = $stage;
    }

    /**
     * Get current stage
     */
    public function getStage(): Stages
    {
        return $this->stage;
    }

    /**
     * Set the backoff time in seconds (for testing).
     */
    public function setBackoff(int $backoff): void
    {
        $this->backoff = $backoff;
    }

    /**
     * Set the max retries (for testing).
     */
    public function setRetries(int $retries): void
    {
        $this->retries = $retries;
    }

    /**
     * Set the idempotency store.
     */
    public function setIdempotencyStore(MemoryIdempotencyStore $store): void
    {
        $this->idempotencyStore = $store;
    }

    /**
     * Get the idempotency store.
     */
    public function getIdempotencyStore(): MemoryIdempotencyStore
    {
        return $this->idempotencyStore;
    }

    /**
     * Check if retries should be enabled for current stage.
     */
    private function shouldRetry(): bool
    {
        return \in_array($this->stage, [Stages::TEST, Stages::TESTING, Stages::PROD, Stages::PRODUCTION], true);
    }

    /**
     * Check if backoff should be used for retries.
     */
    private function shouldUseBackoff(): bool
    {
        return \in_array($this->stage, [Stages::PROD, Stages::PRODUCTION], true);
    }

    /**
     * Handle incoming webhook payload and signature header.
     *
     * @param string $payload Raw request body
     * @param string $sigHeader Stripe-Signature header
     * @param callable $callback Callback function to process the event data
     * @return mixed Result of the callback function
     * @throws SignatureVerificationException If signature verification fails
     * @throws \InvalidArgumentException If event is already processed or invalid
     * @throws \RuntimeException If an error occurs during processing
     */
    public function handle(string $payload, string $sigHeader, callable $callback): mixed
    {
        $this->payloadCheck($payload);

        $this->logger->info('WebhookController: Received payload for processing.', [
            'payload_length' => \strlen($payload),
            'sig_header' => $sigHeader,
            'stage' => $this->stage->value,
        ]);

        $retryCount = 0;
        $maxRetries = $this->shouldRetry() ? $this->retries : 0;

        while ($retryCount <= $maxRetries) {
            try {
                // Use timeout if pcntl is available, regardless of stage
                if (\function_exists('pcntl_fork')) {
                    $this->logger->debug("WebhookController: Using timeout for stage {$this->stage->value}");
                    $result = $this->executeWithTimeout(function () use ($payload, $sigHeader) {
                        return $this->webhookMiddleware->verifyAndProcess($payload, $sigHeader);
                    }, $this->timeout);
                } else {
                    $this->logger->debug("WebhookController: No timeout (pcntl not available) for stage {$this->stage->value}");
                    $result = $this->webhookMiddleware->verifyAndProcess($payload, $sigHeader);
                }

                $this->logger->debug('WebhookController: Event data verified successfully.');

                // Pass event data to callback
                return $callback($result);
            } catch (SignatureVerificationException $e) {
                throw $e;
            } catch (EventAlreadyProcessedException $e) {
                throw $e;
            } catch (RateLimitException | ApiConnectionException | ApiErrorException $e) {
                if ($this->shouldRetry() && $retryCount < $maxRetries) {
                    $this->logger->error('WebhookController: Retriable error occurred', [
                        'error' => $e->getMessage(),
                        'retry_count' => $retryCount,
                        'backoff_time' => $this->shouldUseBackoff() ? $this->backoff : 0,
                        'stage' => $this->stage->value,
                    ]);

                    if ($this->shouldUseBackoff()) {
                        $this->logger->debug("Retrying in {$this->backoff} seconds...");
                        \sleep($this->backoff);
                        $this->backoff += 60;
                    } else {
                        $this->logger->debug("Retrying instantly (no backoff for stage {$this->stage->value})...");
                    }

                    $retryCount++;
                } else {
                    $errorMsg = $this->shouldRetry()
                        ? 'Max retries reached: '
                        : "Stage {$this->stage->value} does not allow retries: ";
                    $this->logger->error('WebhookController: ' . $errorMsg . $e->getMessage());
                    throw new \RuntimeException($errorMsg . $e->getMessage(), $e->getCode(), $e);
                }
            } catch (\Throwable $e) {
                $this->logger->error('WebhookController: An unexpected error occurred', [
                    'error' => $e->getMessage(),
                    'stage' => $this->stage->value,
                ]);
                throw new \RuntimeException('An unexpected error occurred: ' . $e->getMessage(), $e->getCode(), $e);
            }
        }

        $this->logger->error('WebhookController: Maximum retries reached. Processing failed.');
        throw new \RuntimeException('Webhook processing failed after maximum retries.');
    }

    /**
     * Validate the incoming payload.
     */
    public function payloadCheck(string $payload): bool
    {
        $messages = [];

        if ($payload === '') {
            $messages[] = 'Payload is empty.';
        }
        if (\strlen($payload) > $this->maxPayloadSize) {
            $messages[] = 'Payload exceeds maximum size.';
        }
        if (\json_decode($payload, true) === null) {
            $messages[] = 'Payload is not valid JSON.';
        }

        if ($messages !== []) {
            $this->logger->error('WebhookController: ' . $messages[0]);
            throw new \InvalidArgumentException('WebhookController: ' . $messages[0]);
        }

        return true;
    }

    /**
     * Check if event has already been processed.
     */
    public function isEventProcessed(string $eventId): bool
    {
        return $this->idempotencyStore->isProcessed($eventId);
    }

    /**
     * Remove a specific event from processed list.
     */
    public function removeProcessedEvent(string $eventId): void
    {
        $this->idempotencyStore->removeEvent($eventId);
    }

    /**
     * Clear processed events cache.
     */
    public function clearProcessedEvents(): void
    {
        $this->idempotencyStore->clearAll();
    }

    /**
     * Clean up expired events.
     */
    public function cleanupExpiredEvents(): void
    {
        $this->idempotencyStore->cleanupExpired();
    }
}
