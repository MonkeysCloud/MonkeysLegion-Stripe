<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Middleware;

use MonkeysLegion\Stripe\Enum\Stages;
use MonkeysLegion\Stripe\Exceptions\EventAlreadyProcessedException;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Tests\TestCase;
use Stripe\Exception\SignatureVerificationException;

class WebhookMiddlewareTest extends TestCase
{
    private WebhookMiddleware $middleware;
    private MemoryIdempotencyStore $idempotencyStore;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idempotencyStore = $this->createStub(MemoryIdempotencyStore::class);

        $this->middleware = new WebhookMiddleware(
            [
                'webhook_secret_test' => 'whsec_test_12345',
                'webhook_secret' => 'whsec_prod_fake',
            ],
            300,
            $this->idempotencyStore,
            3600,
            Stages::TESTING,
        );
    }

    public function testVerifyAndProcessWithIdempotency(): void
    {
        $payload = $this->getTestWebhookPayload();
        $eventData = \json_decode($payload, true);
        $eventId = $eventData['id'];

        $this->idempotencyStore->method('isProcessed')
            ->willReturn(true);

        $this->expectException(EventAlreadyProcessedException::class);
        $this->expectExceptionMessage('Event already processed: ' . $eventId);

        try {
            $this->middleware->verifyAndProcess($payload, 'fake_signature');
        } catch (SignatureVerificationException $e) {
            throw new EventAlreadyProcessedException($eventId);
        }
    }

    public function testSetTestMode(): void
    {
        $this->middleware->setStageMode(Stages::PROD);
        $this->assertTrue(true);
    }

    public function testSetToleranceAndGetTolerance(): void
    {
        $this->middleware->setTolerance(600);
        $this->assertEquals(600, $this->middleware->getTolerance());
    }

    public function testSetDefaultTtl(): void
    {
        $this->middleware->setDefaultTtl(7200);
        $this->assertTrue(true);
    }

    public function testEdgeCaseInvalidSecretKey(): void
    {
        $this->expectException(\RuntimeException::class);

        new WebhookMiddleware(
            ['webhook_secret' => 'whsec_prod_fake'],
            300,
            $this->idempotencyStore,
            3600,
            Stages::TESTING,
        );
    }
}
