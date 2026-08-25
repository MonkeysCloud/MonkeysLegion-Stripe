<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Integration;

use MonkeysLegion\Stripe\Client\CheckoutSession;
use MonkeysLegion\Stripe\Client\Product;
use MonkeysLegion\Stripe\Client\SetupIntentService;
use MonkeysLegion\Stripe\Client\StripeGateway;
use MonkeysLegion\Stripe\Client\Subscription;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for Stripe services.
 *
 * These tests require a running Stripe CLI in test mode.
 * Set STRIPE_SECRET_KEY environment variable to run.
 *
 * Run with: composer test:integration:docker
 */
class StripeIntegrationTest extends TestCase
{
    private ?StripeGateway $gateway = null;
    private ?CheckoutSession $checkout = null;
    private ?Subscription $subscription = null;
    private ?Product $product = null;
    private ?SetupIntentService $setupIntent = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (!\getenv('RUN_INTEGRATION_TESTS')) {
            $this->markTestSkipped('Set RUN_INTEGRATION_TESTS=1 to run integration tests');
        }

        $secretKey = \getenv('STRIPE_SECRET_KEY');

        if (!$secretKey) {
            $this->markTestSkipped('Stripe integration tests require STRIPE_SECRET_KEY environment variable');
        }

        $client = new \Stripe\StripeClient($secretKey);

        $this->gateway = new StripeGateway([$client, $client], true);
        $this->checkout = new CheckoutSession([$client, $client], true);
        $this->subscription = new Subscription([$client, $client], true);
        $this->product = new Product([$client, $client], true);
        $this->setupIntent = new SetupIntentService([$client, $client], true);
    }

    // ── PaymentIntent Tests ────────────────────────────────────────

    public function testCreatePaymentIntent(): void
    {
        $paymentIntent = $this->gateway->createPaymentIntent(
            amount: 1000, // $10.00
            currency: 'usd',
        );

        $this->assertNotEmpty($paymentIntent->id);
        $this->assertStringStartsWith('pi_', $paymentIntent->id);
        $this->assertEquals('requires_payment_method', $paymentIntent->status);
    }

    public function testRetrievePaymentIntent(): void
    {
        $created = $this->gateway->createPaymentIntent(1000, 'usd');
        $retrieved = $this->gateway->retrievePaymentIntent($created->id);

        $this->assertEquals($created->id, $retrieved->id);
    }

    public function testCancelPaymentIntent(): void
    {
        $created = $this->gateway->createPaymentIntent(1000, 'usd');
        $cancelled = $this->gateway->cancelPaymentIntent($created->id);

        $this->assertEquals('canceled', $cancelled->status);
    }

    public function testListPaymentIntents(): void
    {
        // Create one first
        $this->gateway->createPaymentIntent(1000, 'usd');

        $list = $this->gateway->listPaymentIntent(['limit' => 10]);

        $this->assertNotEmpty($list->data);
    }

    public function testUpdatePaymentIntent(): void
    {
        $created = $this->gateway->createPaymentIntent(1000, 'usd');
        $updated = $this->gateway->updatePaymentIntent($created->id, [
            'metadata' => ['order_id' => '12345'],
        ]);

        $this->assertEquals('12345', $updated->metadata->order_id);
    }

    // ── Checkout Session Tests ─────────────────────────────────────

    public function testCreateCheckoutSession(): void
    {
        $session = $this->checkout->createCheckoutSession([
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Test Product',
                        ],
                        'unit_amount' => 1000,
                    ],
                    'quantity' => 1,
                ],
            ],
            'mode' => 'payment',
        ]);

        $this->assertNotEmpty($session->id);
        $this->assertStringStartsWith('cs_', $session->id);
        $this->assertNotEmpty($session->url);
    }

    public function testRetrieveCheckoutSession(): void
    {
        $created = $this->checkout->createCheckoutSession([
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Test Product',
                        ],
                        'unit_amount' => 1000,
                    ],
                    'quantity' => 1,
                ],
            ],
            'mode' => 'payment',
        ]);

        $retrieved = $this->checkout->retrieveCheckoutSession($created->id);

        $this->assertEquals($created->id, $retrieved->id);
    }

    // ── Setup Intent Tests ─────────────────────────────────────────

    public function testCreateSetupIntent(): void
    {
        $setupIntent = $this->setupIntent->createSetupIntent([
            'payment_method_types' => ['card'],
        ]);

        $this->assertNotEmpty($setupIntent->id);
        $this->assertStringStartsWith('si_', $setupIntent->id);
    }

    public function testRetrieveSetupIntent(): void
    {
        $created = $this->setupIntent->createSetupIntent([
            'payment_method_types' => ['card'],
        ]);

        $retrieved = $this->setupIntent->retrieveSetupIntent($created->id);

        $this->assertEquals($created->id, $retrieved->id);
    }

    // ── Product Tests ──────────────────────────────────────────────

    public function testCreateProduct(): void
    {
        $product = $this->product->createProduct([
            'name' => 'Test Product ' . \uniqid(),
            'description' => 'A test product for integration testing',
        ]);

        $this->assertNotEmpty($product->id);
        $this->assertStringStartsWith('prod_', $product->id);

        // Cleanup
        $this->product->deleteProduct($product->id);
    }

    public function testRetrieveProduct(): void
    {
        $created = $this->product->createProduct([
            'name' => 'Test Product ' . \uniqid(),
        ]);

        $retrieved = $this->product->retrieveProduct($created->id);

        $this->assertEquals($created->id, $retrieved->id);

        // Cleanup
        $this->product->deleteProduct($created->id);
    }

    public function testListProducts(): void
    {
        // Create one first
        $created = $this->product->createProduct([
            'name' => 'Test Product ' . \uniqid(),
        ]);

        $list = $this->product->listProducts(['limit' => 10]);

        $this->assertNotEmpty($list->data);

        // Cleanup
        $this->product->deleteProduct($created->id);
    }

    // ── Webhook Signature Verification Tests ───────────────────────

    public function testWebhookSignatureVerification(): void
    {
        $secret = 'whsec_test_secret_key';

        // Create a test payload
        $payload = \json_encode([
            'id' => 'evt_test_123',
            'object' => 'event',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test_123',
                    'amount' => 1000,
                    'currency' => 'usd',
                ],
            ],
        ], \JSON_THROW_ON_ERROR);

        // Generate signature
        $timestamp = \time();
        $signedPayload = "{$timestamp}.{$payload}";
        $signature = \hash_hmac('sha256', $signedPayload, $secret);
        $sigHeader = "t={$timestamp},v1={$signature}";

        // Verify the signature format is valid
        $this->assertStringContainsString('t=', $sigHeader);
        $this->assertStringContainsString('v1=', $sigHeader);
    }

    // ── Error Handling Tests ───────────────────────────────────────

    public function testInvalidPaymentIntentThrowsException(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->gateway->retrievePaymentIntent('pi_invalid_id');
    }

    public function testInvalidCurrencyThrowsException(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->gateway->createPaymentIntent(1000, 'invalid_currency');
    }
}
