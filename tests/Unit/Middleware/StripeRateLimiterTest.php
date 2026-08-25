<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Middleware;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\RateLimit\Algorithm;
use MonkeysLegion\RateLimit\Exceptions\RateLimitExceededException;
use MonkeysLegion\RateLimit\RateLimiterManager;
use MonkeysLegion\Stripe\Middleware\StripeRateLimiter;
use PHPUnit\Framework\TestCase;

class StripeRateLimiterTest extends TestCase
{
    private StripeRateLimiter $rateLimiter;

    protected function setUp(): void
    {
        $logger = $this->createStub(LoggerInterface::class);
        $this->rateLimiter = new StripeRateLimiter($logger);
    }

    public function testGetManagerReturnsRateLimiterManager(): void
    {
        $manager = $this->rateLimiter->getManager();

        $this->assertInstanceOf(RateLimiterManager::class, $manager);
    }

    public function testSetManagerReplacesManager(): void
    {
        $newManager = new RateLimiterManager();
        $this->rateLimiter->setManager($newManager);

        $this->assertSame($newManager, $this->rateLimiter->getManager());
    }

    public function testExecuteReturnsCallbackResult(): void
    {
        $result = $this->rateLimiter->execute(
            fn () => 'test_result',
            'stripe_api',
            100,
            60,
        );

        $this->assertSame('test_result', $result);
    }

    public function testExecuteReturnsComplexResult(): void
    {
        $data = ['id' => 'cus_test', 'email' => 'test@example.com'];

        $result = $this->rateLimiter->execute(
            fn () => $data,
            'stripe_api',
            100,
            60,
        );

        $this->assertSame($data, $result);
    }

    public function testExecuteWithSlidingWindowAlgorithm(): void
    {
        $result = $this->rateLimiter->execute(
            fn () => 'sliding_window_result',
            'stripe_api',
            100,
            60,
            Algorithm::SlidingWindow,
        );

        $this->assertSame('sliding_window_result', $result);
    }

    public function testExecuteExceedsRateLimit(): void
    {
        // Set very low limit
        $this->rateLimiter->execute(
            fn () => 'first',
            'limited_key',
            2,  // max 2 attempts
            60,
        );

        $this->rateLimiter->execute(
            fn () => 'second',
            'limited_key',
            2,
            60,
        );

        $this->expectException(RateLimitExceededException::class);

        $this->rateLimiter->execute(
            fn () => 'third',
            'limited_key',
            2,
            60,
        );
    }

    public function testIsLimitedReturnsFalseWhenNotExceeded(): void
    {
        $isLimited = $this->rateLimiter->isLimited('check_key', 100, 60);

        $this->assertFalse($isLimited);
    }

    public function testRemainingReturnsPositiveWhenNotExceeded(): void
    {
        $remaining = $this->rateLimiter->remaining('remaining_key', 100, 60);

        $this->assertGreaterThan(0, $remaining);
    }

    public function testClearResetsRateLimit(): void
    {
        // Consume some tokens
        $this->rateLimiter->execute(fn () => null, 'clear_key', 2, 60);

        // Clear
        $this->rateLimiter->clear('clear_key');

        // Should not be limited
        $this->assertFalse($this->rateLimiter->isLimited('clear_key', 2, 60));
    }

    public function testDefineRegistersNamedLimiter(): void
    {
        $this->rateLimiter->define('custom_limiter', function () {
            return [
                'maxAttempts' => 50,
                'windowSeconds' => 30,
            ];
        });

        $manager = $this->rateLimiter->getManager();

        $this->assertTrue($manager->hasLimiter('custom_limiter'));
    }

    public function testExecuteWithDifferentKeysAreIndependent(): void
    {
        // Exhaust key_a
        $this->rateLimiter->execute(fn () => null, 'key_a', 1, 60);

        $this->expectException(RateLimitExceededException::class);
        $this->rateLimiter->execute(fn () => null, 'key_a', 1, 60);
    }

    public function testExecuteWithDifferentKeysNotExhausted(): void
    {
        // Exhaust key_a
        $this->rateLimiter->execute(fn () => null, 'key_a', 1, 60);

        // key_b should still work
        $result = $this->rateLimiter->execute(fn () => 'ok', 'key_b', 1, 60);
        $this->assertSame('ok', $result);
    }
}
