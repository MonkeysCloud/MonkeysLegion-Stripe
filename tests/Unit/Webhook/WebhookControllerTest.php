<?php

namespace MonkeysLegion\Stripe\Tests\Unit\Webhook;

use MonkeysLegion\Stripe\Tests\TestCase;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Enum\Stages;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\RateLimitException;
use PHPUnit\Framework\MockObject\MockObject;

class WebhookControllerTest extends TestCase
{
    private WebhookController $webhookController;
    /** @var WebhookMiddleware&MockObject */
    private WebhookMiddleware $webhookMiddleware;
    /** @var MemoryIdempotencyStore&MockObject */
    private MemoryIdempotencyStore $idempotencyStore;
    private const CONFIG = [
        'timeout' => 5,
        'webhook_retries' => 2,
        'backoff' => 0,
        'max_payload_size' => 131072,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->webhookMiddleware = $this->createMock(WebhookMiddleware::class);
        $this->webhookMiddleware->method('getStage')
            ->willReturn(Stages::TESTING);
        $this->idempotencyStore = $this->createMock(MemoryIdempotencyStore::class);
        // Run mock callbacks in this process so retry state and expectations persist.
        $this->webhookController = $this->getMockBuilder(WebhookController::class)
            ->setConstructorArgs([$this->webhookMiddleware, $this->idempotencyStore, self::CONFIG, $this->nullLogger()])
            ->onlyMethods(['executeWithTimeout'])
            ->getMock();
        $this->webhookController->method('executeWithTimeout')
            ->willReturnCallback(static fn (callable $callback, int $timeout) => $callback());
    }

    public function testHandleValidPayload(): void
    {
        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader($payload, $this->webhookMiddleware->getEndPointSecret());
        $eventData = json_decode($payload, true);

        $this->webhookMiddleware->method('verifyAndProcess')
            ->with($payload, $sigHeader)
            ->willReturn($eventData);

        $callbackCalled = false;
        $result = $this->webhookController->handle($payload, $sigHeader, function ($data) use (&$callbackCalled, $eventData) {
            $callbackCalled = true;
            $this->assertEquals($eventData, $data);
            return 'success';
        });

        $this->assertTrue($callbackCalled);
        $this->assertEquals('success', $result);
    }

    public function testHandleInvalidPayload(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('WebhookController: Payload is not valid JSON.');

        $this->webhookController->handle('not-json', 'test_signature', function () {
            return 'should not be called';
        });
    }

    public function testHandleEmptyPayload(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('WebhookController: Payload is empty.');

        $this->webhookController->handle('', 'test_signature', function () {
            return 'should not be called';
        });
    }

    public function testHandlePayloadTooLarge(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Payload exceeds maximum size');

        // Generate a payload larger than allowed
        $largePayload = json_encode([
            'data' => str_repeat('a', 129 * 1024)
        ]);

        $this->webhookController->handle($largePayload, 'test_signature', function () {
            return 'should not be called';
        });
    }

    public function testHandleWithSignatureVerificationFailure(): void
    {
        $payload = $this->getTestWebhookPayload();
        $sigHeader = 'invalid_signature';

        $this->webhookMiddleware->method('verifyAndProcess')
            ->with($payload, $sigHeader)
            ->willThrowException(new SignatureVerificationException('Invalid signature', 401));

        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage('Invalid signature');

        $this->webhookController->handle($payload, $sigHeader, function () {
            return 'should not be called';
        });
    }

    public function testHandleWithMaxRetriesExceeded(): void
    {
        $this->webhookMiddleware->expects($this->exactly(3))
            ->method('verifyAndProcess')
            ->willThrowException(new RateLimitException('Rate limited', 429));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Max retries reached: Rate limited');

        $this->webhookController->handle($this->getTestWebhookPayload(), 'invalid_sig', function () {
            return 'should not be called';
        });
    }

    public function testIsEventProcessed(): void
    {
        $eventId = 'evt_test123';

        $this->idempotencyStore->expects($this->once())
            ->method('isProcessed')
            ->with($eventId)
            ->willReturn(true);

        $this->assertTrue($this->webhookController->isEventProcessed($eventId));
    }

    public function testRemoveProcessedEvent(): void
    {
        $eventId = 'evt_test123';

        $this->idempotencyStore->expects($this->once())
            ->method('removeEvent')
            ->with($eventId);

        $this->webhookController->removeProcessedEvent($eventId);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('retryStages')]
    public function testHandleWithRetriableError(Stages $stage): void
    {
        $this->webhookController->setStage($stage);
        $payload = $this->getTestWebhookPayload();
        $event = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $attempts = 0;
        $this->webhookMiddleware->expects($this->exactly(2))
            ->method('verifyAndProcess')
            ->willReturnCallback(function () use ($event, &$attempts): array {
                if (++$attempts === 1) {
                    throw new RateLimitException('Rate limited', 429);
                }
                return $event;
            });

        $result = $this->webhookController->handle($payload, 'test_signature', fn (array $data) => $data['id']);

        self::assertSame($event['id'], $result);
    }

    public static function retryStages(): iterable
    {
        yield 'production' => [Stages::PROD];
        yield 'testing' => [Stages::TEST];
    }

    public function testHandleWithRetriableErrorInDevStage(): void
    {
        // Set to dev stage to disable retries and backoff completely
        $this->webhookController->setStage(Stages::DEV);

        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader(
            $payload,
            $this->webhookMiddleware->getEndPointSecret()
        );

        // Mock the middleware to always fail with rate limit error
        $this->webhookMiddleware->method('verifyAndProcess')
            ->willThrowException(new RateLimitException('Rate limited', 429));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Stage dev does not allow retries');

        $this->webhookController->handle($payload, $sigHeader, function () {
            return 'should not be called';
        });
    }

}
