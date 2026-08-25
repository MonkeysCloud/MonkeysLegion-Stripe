<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Logging;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Logging\StripeLogger;
use PHPUnit\Framework\TestCase;

class StripeLoggerTest extends TestCase
{
    private LoggerInterface $logger;
    private StripeLogger $stripeLogger;

    protected function setUp(): void
    {
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->stripeLogger = new StripeLogger($this->logger);
    }

    public function testGetLoggerReturnsLoggerInterface(): void
    {
        $this->assertSame($this->logger, $this->stripeLogger->getLogger());
    }

    public function testLogApiCallDelegatesToLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->stringContains('paymentIntents.create'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('paymentIntents', $context['resource']);
                    $this->assertSame('create', $context['operation']);
                    $this->assertSame('test', $context['mode']);
                    $this->assertArrayHasKey('params', $context);
                    $this->assertArrayHasKey('timestamp', $context);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logApiCall('paymentIntents', 'create', ['amount' => 1000]);
    }

    public function testLogApiSuccessDelegatesToLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->stringContains('paymentIntents.create'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('pi_test123', $context['object_id']);
                    $this->assertSame(45.2, $context['latency_ms']);
                    $this->assertSame('success', $context['status']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logApiSuccess('paymentIntents', 'create', 'pi_test123', 45.2);
    }

    public function testLogApiErrorDelegatesToLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                $this->stringContains('paymentIntents.create'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('card_declined', $context['error_code']);
                    $this->assertSame(402, $context['http_status']);
                    $this->assertSame('req_test', $context['request_id']);
                    $this->assertSame('error', $context['status']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logApiError('paymentIntents', 'create', 'card_declined', 120, 402, 'req_test');
    }

    public function testLogWebhookReceivedDelegatesToLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->stringContains('charge.succeeded'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('charge.succeeded', $context['event_type']);
                    $this->assertSame('evt_test', $context['event_id']);
                    $this->assertSame('webhook', $context['type']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logWebhookReceived('charge.succeeded', 'evt_test');
    }

    public function testLogWebhookProcessedSuccess(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->stringContains('charge.succeeded'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('success', $context['status']);
                    $this->assertSame('webhook', $context['type']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logWebhookProcessed('charge.succeeded', 'MyHandler', true, 15.5);
    }

    public function testLogWebhookProcessedError(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(
                $this->stringContains('charge.succeeded'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('error', $context['status']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logWebhookProcessed('charge.succeeded', 'MyHandler', false, 5.0);
    }

    public function testLogIdempotencyEventDelegatesToLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('debug')
            ->with(
                $this->stringContains('hit'),
                $this->callback(function (array $context) {
                    $this->assertTrue($context['stripe']);
                    $this->assertSame('key_123', $context['idempotency_key']);
                    $this->assertSame('hit', $context['event']);
                    $this->assertSame('idempotency', $context['type']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logIdempotencyEvent('key_123', 'hit');
    }

    public function testSanitizeParamsRedactsSensitiveData(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->anything(),
                $this->callback(function (array $context) {
                    // Sensitive keys should be redacted
                    $this->assertSame('[REDACTED]', $context['params']['card']);
                    $this->assertSame('[REDACTED]', $context['params']['cvc']);
                    $this->assertSame('[REDACTED]', $context['params']['token']);
                    // Non-sensitive keys should be preserved
                    $this->assertSame(1000, $context['params']['amount']);
                    $this->assertSame('usd', $context['params']['currency']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logApiCall('paymentIntents', 'create', [
            'amount' => 1000,
            'currency' => 'usd',
            'card' => '4242424242424242',
            'cvc' => '123',
            'token' => 'tok_test',
        ]);
    }

    public function testSanitizeParamsRedactsNestedSensitiveData(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                $this->anything(),
                $this->callback(function (array $context) {
                    // Nested sensitive keys should be redacted
                    $this->assertSame('[REDACTED]', $context['params']['source']['cvc']);
                    $this->assertSame('4242424242424242', $context['params']['source']['number']);
                    return true;
                }),
            );

        $stripeLogger = new StripeLogger($logger);
        $stripeLogger->logApiCall('paymentIntents', 'create', [
            'source' => [
                'number' => '4242424242424242',
                'cvc' => '123',
            ],
        ]);
    }
}
