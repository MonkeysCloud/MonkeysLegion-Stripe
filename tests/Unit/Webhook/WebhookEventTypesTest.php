<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Webhook;

use MonkeysLegion\Stripe\Enum\WebhookEventTypes;
use PHPUnit\Framework\TestCase;

class WebhookEventTypesTest extends TestCase
{
    public function testEventTypesAreStrings(): void
    {
        $types = WebhookEventTypes::cases();
        $this->assertNotEmpty($types);

        foreach ($types as $type) {
            $this->assertIsString($type->value);
            $this->assertNotEmpty($type->value);
            $this->assertStringContainsString('.', $type->value);
        }
    }

    public function testChargeSucceededType(): void
    {
        $this->assertSame('charge.succeeded', WebhookEventTypes::CHARGE_SUCCEEDED->value);
    }

    public function testPaymentIntentSucceededType(): void
    {
        $this->assertSame('payment_intent.succeeded', WebhookEventTypes::PAYMENT_INTENT_SUCCEEDED->value);
    }

    public function testCustomerSubscriptionCreatedType(): void
    {
        $this->assertSame('customer.subscription.created', WebhookEventTypes::CUSTOMER_SUBSCRIPTION_CREATED->value);
    }

    public function testInvoicePaidType(): void
    {
        $this->assertSame('invoice.paid', WebhookEventTypes::INVOICE_PAID->value);
    }

    public function testCheckoutSessionCompletedType(): void
    {
        $this->assertSame('checkout.session.completed', WebhookEventTypes::CHECKOUT_SESSION_COMPLETED->value);
    }

    public function testTransferCreatedType(): void
    {
        $this->assertSame('transfer.created', WebhookEventTypes::TRANSFER_CREATED->value);
    }

    public function testAllTypesMatchStripeFormat(): void
    {
        $types = WebhookEventTypes::cases();

        foreach ($types as $type) {
            $parts = \explode('.', $type->value);
            $this->assertGreaterThanOrEqual(2, \count($parts), "Event type '{$type->value}' should have at least 2 parts");
        }
    }

    public function testFromValue(): void
    {
        $type = WebhookEventTypes::tryFrom('charge.succeeded');
        $this->assertNotNull($type);
        $this->assertSame(WebhookEventTypes::CHARGE_SUCCEEDED, $type);
    }

    public function testFromInvalidValue(): void
    {
        $type = WebhookEventTypes::tryFrom('invalid.type');
        $this->assertNull($type);
    }
}
