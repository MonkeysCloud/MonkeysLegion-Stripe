<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Middleware;

use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\RateLimit\Algorithm;
use MonkeysLegion\RateLimit\Exceptions\RateLimitExceededException;
use MonkeysLegion\RateLimit\RateLimiterManager;
use MonkeysLegion\RateLimit\Support\RateLimitResult;
use RuntimeException;

/**
 * Rate limiting middleware for Stripe API calls.
 *
 * Wraps Stripe API calls with rate limiting using MonkeysLegion Rate Limit.
 * Supports configurable limits per stage (test vs production).
 */
class StripeRateLimiter
{
    private RateLimiterManager $manager;

    public function __construct(
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
        $this->manager = new RateLimiterManager();
    }

    /**
     * Set the rate limiter manager.
     */
    public function setManager(RateLimiterManager $manager): void
    {
        $this->manager = $manager;
    }

    /**
     * Get the rate limiter manager.
     */
    public function getManager(): RateLimiterManager
    {
        return $this->manager;
    }

    /**
     * Execute a callback with rate limiting.
     *
     * Uses the RateLimiterManager to check if the request is allowed,
     * then executes the callback. Throws RateLimitExceededException if exceeded.
     *
     * @template T
     * @param callable(): T $callback The API call to execute
     * @param string $key The rate limit key (e.g., 'stripe_api')
     * @param int $maxAttempts Maximum attempts per window
     * @param int $windowSeconds Window size in seconds
     * @param Algorithm $algorithm Rate limiting algorithm to use
     * @return T
     * @throws RateLimitExceededException If rate limit exceeded
     */
    public function execute(
        callable $callback,
        string $key = 'stripe_api',
        int $maxAttempts = 100,
        int $windowSeconds = 60,
        Algorithm $algorithm = Algorithm::TokenBucket,
    ): mixed {
        $result = $this->manager->attempt($key, $maxAttempts, $windowSeconds, $algorithm);

        if ($result->exceeded) {
            $this->logger->warning('StripeRateLimiter: Rate limit exceeded', [
                'key' => $key,
                'max_attempts' => $maxAttempts,
                'window' => $windowSeconds,
                'retry_after' => $result->retryAfter,
            ]);

            throw new RateLimitExceededException($result);
        }

        $this->logger->debug('StripeRateLimiter: Request allowed', [
            'key' => $key,
            'remaining' => $result->remaining,
            'limit' => $result->limit,
        ]);

        return $callback();
    }

    /**
     * Check if a rate limit has been exceeded without consuming a token.
     */
    public function isLimited(
        string $key,
        int $maxAttempts = 100,
        int $windowSeconds = 60,
    ): bool {
        return $this->manager->tooManyAttempts($key, $maxAttempts, $windowSeconds);
    }

    /**
     * Get remaining attempts for a key.
     */
    public function remaining(
        string $key,
        int $maxAttempts = 100,
        int $windowSeconds = 60,
    ): int {
        return $this->manager->remaining($key, $maxAttempts, $windowSeconds);
    }

    /**
     * Clear rate limit state for a key.
     */
    public function clear(string $key): void
    {
        $this->manager->clear($key);
    }

    /**
     * Define a named rate limiter configuration.
     *
     * @param string $name The limiter name (e.g., 'stripe_api', 'stripe_webhooks')
     * @param callable(): array{name: string, maxAttempts: int, windowSeconds: int, by?: string, algorithm?: string} $callback
     */
    public function define(string $name, callable $callback): void
    {
        $this->manager->define($name, \Closure::fromCallable($callback));
    }
}
