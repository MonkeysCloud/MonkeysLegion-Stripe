<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests;

use MonkeysLegion\DI\Container;
use MonkeysLegion\DI\Contracts\ContainerInterface;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Mlc\Config as MlcConfig;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    protected ContainerInterface $container;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = $this->createContainer();
    }

    /**
     * Create a mock DI container with test configuration.
     */
    protected function createContainer(): ContainerInterface
    {
        $container = new Container();

        // Register test Stripe config as factory closures (Container::set requires callable|object)
        $container->set('stripe.test_key', fn () => 'sk_test_1234');
        $container->set('stripe.secret_key', fn () => 'sk_test_1234');
        $container->set('stripe.publishable_key', fn () => 'pk_test_1234');
        $container->set('stripe.webhook_secret', fn () => 'whsec_test_secret');
        $container->set('stripe.webhook_secret_test', fn () => 'whsec_test_secret');
        $container->set('stripe.webhook_tolerance', fn () => 300);
        $container->set('stripe.webhook_default_ttl', fn () => 172800);
        $container->set('stripe.mode', fn () => 'test');

        // Register MLC Config with test stripe values
        $container->set(MlcConfig::class, fn () => new MlcConfig([
            'stripe' => [
                'timeout' => 5,
                'webhook_retries' => 2,
                'backoff' => 1,
                'max_payload_size' => 131072,
                'webhook_tolerance' => 300,
                'webhook_default_ttl' => 172800,
            ],
        ]));

        return $container;
    }

    /**
     * Create a mock logger for testing.
     */
    protected function createMockLogger(): LoggerInterface
    {
        return $this->getMockBuilder(LoggerInterface::class)->getMock();
    }

    /**
     * Get a test webhook payload.
     */
    protected function getTestWebhookPayload(): string
    {
        return \json_encode([
            'id' => 'evt_' . \uniqid(),
            'object' => 'event',
            'api_version' => '2025-04-30',
            'created' => \time(),
            'data' => [
                'object' => [
                    'id' => 'ch_' . \uniqid(),
                    'object' => 'charge',
                    'amount' => 2000,
                    'currency' => 'usd',
                ],
            ],
            'type' => 'charge.succeeded',
            'livemode' => false,
        ], \JSON_THROW_ON_ERROR);
    }

    /**
     * Generate a test signature header.
     */
    protected function getTestSignatureHeader(string $payload, string $secret): string
    {
        $timestamp = \time();
        $signedPayload = "{$timestamp}.{$payload}";
        $signature = \hash_hmac('sha256', $signedPayload, $secret);

        return "t={$timestamp},v1={$signature}";
    }
}
