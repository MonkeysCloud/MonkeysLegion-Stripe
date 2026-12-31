<?php

namespace MonkeysLegion\Stripe\Tests\Integration\Webhook;

use MonkeysLegion\Stripe\Enum\Stages;
use MonkeysLegion\Stripe\Exceptions\EventAlreadyProcessedException;
use MonkeysLegion\Stripe\Tests\TestCase;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Storage\Stores\SQLiteStore;

class WebhookProcessingTest extends TestCase
{
    private WebhookController $webhookController;
    private string $webhookSecret;
    private string $tmpDbFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->webhookSecret = 'whsec_test_12345';

        // Create temp SQLite file
        $this->tmpDbFile = tempnam(sys_get_temp_dir(), 'test_idempotency_');
        $store = new SQLiteStore('idempotency_store', $this->tmpDbFile);
        $idempotencyStore = new MemoryIdempotencyStore();
        $idempotencyStore->setStore($store);

        // Create middleware with real components
        $webhookMiddleware = new WebhookMiddleware(
            [
                'webhook_secret_test' => $this->webhookSecret,
                'webhook_secret' => 'whsec_live_fake'
            ],
            300,
            $idempotencyStore,
            3600,
            Stages::TESTING
        );

        // Create controller with real components
        $this->webhookController = new WebhookController(
            $webhookMiddleware,
            $idempotencyStore,
            ['timeout' => 2, 'webhook_retries' => 1],
            $this->nullLogger()
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Remove temp SQLite file if it exists
        if (file_exists($this->tmpDbFile)) {
            @unlink($this->tmpDbFile);
        }
    }

    public function testWebhookProcessingEndToEnd(): void
    {
        $payload = $this->getTestWebhookPayload();
        $signature = $this->getTestSignatureHeader($payload, $this->webhookSecret);

        $result = $this->webhookController->handle($payload, $signature, fn (array $event) => $event['type']);

        self::assertSame('charge.succeeded', $result);
    }

    public function testIdempotency(): void
    {
        $payload = $this->getTestWebhookPayload();
        $header = $this->getTestSignatureHeader($payload, $this->webhookSecret);

        $this->webhookController->handle($payload, $header, function () {
            return true;
        });

        // Test idempotency check (second call should be rejected)
        $this->expectException(EventAlreadyProcessedException::class);
        $this->expectExceptionMessage('Event already processed');

        $this->webhookController->handle($payload, $header, function () {
            return true;
        });
    }
}
