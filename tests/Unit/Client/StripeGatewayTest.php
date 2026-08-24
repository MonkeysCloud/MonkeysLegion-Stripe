<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Stripe\Tests\TestCase;
use MonkeysLegion\Stripe\Client\StripeGateway;
use Stripe\StripeClient;

class StripeGatewayTest extends TestCase
{
    private StripeGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $loggerStub = $this->createStub(LoggerInterface::class);

        // Use real StripeClient with fake key - tests validation logic only
        $stripeClient = new StripeClient('sk_test_fake_key');

        $this->gateway = new StripeGateway([$stripeClient], true, $loggerStub);
    }

    public function testSearchPaymentIntentWithoutQueryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "query" parameter is required');

        $this->gateway->searchPaymentIntent([]);
    }

    public function testSearchPaymentIntentWithEmptyQueryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "query" parameter is required');

        $this->gateway->searchPaymentIntent(['query' => '']);
    }

    public function testCreatePaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'createPaymentIntent'));
    }

    public function testRetrievePaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'retrievePaymentIntent'));
    }

    public function testConfirmPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'confirmPaymentIntent'));
    }

    public function testCancelPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'cancelPaymentIntent'));
    }

    public function testCapturePaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'capturePaymentIntent'));
    }

    public function testRefundPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'refundPaymentIntent'));
    }

    public function testListPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'listPaymentIntent'));
    }

    public function testUpdatePaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'updatePaymentIntent'));
    }

    public function testIncrementAuthorizationMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'incrementAuthorization'));
    }

    public function testSearchPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'searchPaymentIntent'));
    }

    public function testIsValidPaymentIntentMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'isValidPaymentIntent'));
    }

    public function testSetTestModeMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'setTestMode'));
    }

    public function testGetStripeClientMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'getStripeClient'));
    }

    public function testSetLoggerMethodExists(): void
    {
        $this->assertTrue(method_exists($this->gateway, 'setLogger'));
    }
}
