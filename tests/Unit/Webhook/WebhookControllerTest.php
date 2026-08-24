<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Webhook;

use MonkeysLegion\DI\Container;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Mlc\Config as MlcConfig;
use MonkeysLegion\Stripe\Tests\TestCase;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Enum\Stages;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\RateLimitException;

class WebhookControllerTest extends TestCase
{
    private WebhookController $webhookController;
    private WebhookMiddleware $webhookMiddleware;
    private MemoryIdempotencyStore $idempotencyStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->webhookMiddleware = $this->createStub(WebhookMiddleware::class);
        $this->webhookMiddleware->method('getStage')
            ->willReturn(Stages::TESTING);

        $this->idempotencyStore = $this->createStub(MemoryIdempotencyStore::class);

        $this->webhookController = new WebhookController(
            $this->webhookMiddleware,
            $this->idempotencyStore,
            $this->container,
            $this->createStub(LoggerInterface::class)
        );
    }

    protected function tearDown(): void
    {
        $reflection = new \ReflectionProperty($this->webhookController, 'backoff');
        $reflection->setAccessible(true);
        $reflection->setValue($this->webhookController, 60);

        $this->webhookController->clearProcessedEvents();
        $_ENV['APP_ENV'] = 'testing';

        parent::tearDown();
    }

    public function testHandleValidPayload(): void
    {
        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader($payload, $this->webhookMiddleware->getEndPointSecret());
        $eventData = json_decode($payload, true);

        $this->webhookMiddleware->method('verifyAndProcess')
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

        $largePayload = json_encode([
            'data' => str_repeat('a', 129 * 1024),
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
            ->willThrowException(new SignatureVerificationException('Invalid signature', 401));

        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessage('Invalid signature');

        $this->webhookController->handle($payload, $sigHeader, function () {
            return 'should not be called';
        });
    }

    public function testHandleWithRetriableError(): void
    {
        $reflection = new \ReflectionProperty($this->webhookController, 'retries');
        $reflection->setAccessible(true);
        $reflection->setValue($this->webhookController, 1);

        $this->webhookMiddleware->setStageMode(Stages::PROD);
        $this->webhookController->setStage(Stages::PROD);

        $event = $this->createStub(\Stripe\Event::class);

        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader(
            $payload,
            $this->webhookMiddleware->getEndPointSecret()
        );

        $this->webhookMiddleware->method('verifyAndProcess')
            ->willReturnCallback(function () use ($event) {
                static $count = 0;
                $count++;
                if ($count === 1) {
                    throw new RateLimitException('Rate limited', 429);
                }
                return $event;
            });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Max retries reached: Rate limited');

        $callbackCalled = false;

        $result = $this->webhookController->handle(
            $payload,
            $sigHeader,
            function () use (&$callbackCalled) {
                $callbackCalled = true;
                return 'success';
            }
        );

        $this->assertTrue($callbackCalled, 'Callback should have been called.');
        $this->assertEquals('success', $result, 'Handle should return the callback result.');
    }

    public function testHandleWithMaxRetriesExceeded(): void
    {
        $webhookMiddleware = $this->createStub(WebhookMiddleware::class);
        $webhookMiddleware->method('getStage')->willReturn(Stages::TESTING);
        $webhookMiddleware->method('getEndPointSecret')->willReturn('whsec_test');
        $webhookMiddleware->method('verifyAndProcess')
            ->willThrowException(new RateLimitException('Rate limited', 429));

        $controller = new WebhookController(
            $webhookMiddleware,
            $this->idempotencyStore,
            $this->container,
            $this->createStub(LoggerInterface::class)
        );
        $controller->setStage(Stages::TESTING);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Max retries reached: Rate limited');

        $controller->handle('{}', 'invalid_sig', function () {
            return 'should not be called';
        });
    }

    public function testIsEventProcessed(): void
    {
        $eventId = 'evt_test123';

        $idempotencyStore = $this->createMock(MemoryIdempotencyStore::class);
        $idempotencyStore->expects($this->once())
            ->method('isProcessed')
            ->with($eventId)
            ->willReturn(true);

        $controller = new WebhookController(
            $this->webhookMiddleware,
            $idempotencyStore,
            $this->container,
            $this->createStub(LoggerInterface::class)
        );

        $this->assertTrue($controller->isEventProcessed($eventId));
    }

    public function testRemoveProcessedEvent(): void
    {
        $eventId = 'evt_test123';

        $idempotencyStore = $this->createMock(MemoryIdempotencyStore::class);
        $idempotencyStore->expects($this->once())
            ->method('removeEvent')
            ->with($eventId);

        $controller = new WebhookController(
            $this->webhookMiddleware,
            $idempotencyStore,
            $this->container,
            $this->createStub(LoggerInterface::class)
        );

        $controller->removeProcessedEvent($eventId);
    }

    public function testHandleWithRetriableErrorInProdStage(): void
    {
        $this->webhookController->setStage(Stages::PROD);

        $event = $this->createStub(\Stripe\Event::class);

        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader(
            $payload,
            $this->webhookMiddleware->getEndPointSecret()
        );

        $this->webhookMiddleware->method('verifyAndProcess')
            ->willReturnCallback(function () use ($event) {
                static $count = 0;
                $count++;
                if ($count === 1) {
                    throw new RateLimitException('Rate limited', 429);
                }
                return $event;
            });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Max retries reached: Rate limited');

        $callbackCalled = false;

        $result = $this->webhookController->handle(
            $payload,
            $sigHeader,
            function () use (&$callbackCalled) {
                $callbackCalled = true;
                return 'success';
            }
        );

        $this->assertTrue($callbackCalled, 'Callback should have been called.');
        $this->assertEquals('success', $result, 'Handle should return the callback result.');
    }

    public function testHandleWithRetriableErrorInTestStage(): void
    {
        $this->webhookController->setStage(Stages::TEST);

        $event = $this->createStub(\Stripe\Event::class);

        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader(
            $payload,
            $this->webhookMiddleware->getEndPointSecret()
        );

        $this->webhookMiddleware->method('verifyAndProcess')
            ->willReturnCallback(function () use ($event) {
                static $count = 0;
                $count++;
                if ($count === 1) {
                    throw new RateLimitException('Rate limited', 429);
                }
                return $event;
            });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Max retries reached: Rate limited');

        $callbackCalled = false;

        $result = $this->webhookController->handle(
            $payload,
            $sigHeader,
            function () use (&$callbackCalled) {
                $callbackCalled = true;
                return 'success';
            }
        );

        $this->assertTrue($callbackCalled, 'Callback should have been called.');
        $this->assertEquals('success', $result, 'Handle should return the callback result.');
    }

    public function testHandleWithRetriableErrorInDevStage(): void
    {
        $this->webhookController->setStage(Stages::DEV);

        $payload = $this->getTestWebhookPayload();
        $sigHeader = $this->getTestSignatureHeader(
            $payload,
            $this->webhookMiddleware->getEndPointSecret()
        );

        $this->webhookMiddleware->method('verifyAndProcess')
            ->willThrowException(new RateLimitException('Rate limited', 429));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Stage dev does not allow retries');

        $this->webhookController->handle($payload, $sigHeader, function () {
            return 'should not be called';
        });
    }
}
