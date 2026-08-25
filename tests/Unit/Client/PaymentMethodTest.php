<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\PaymentMethod;
use MonkeysLegion\Stripe\Interface\PaymentMethodInterface;
use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{
    private PaymentMethod $paymentMethod;

    protected function setUp(): void
    {
        $this->paymentMethod = new PaymentMethod([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(PaymentMethod::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(PaymentMethodInterface::class, $this->paymentMethod);
    }

    public function testCreatePaymentMethodMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'createPaymentMethod'));
    }

    public function testRetrievePaymentMethodMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'retrievePaymentMethod'));
    }

    public function testUpdatePaymentMethodMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'updatePaymentMethod'));
    }

    public function testListPaymentMethodsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'listPaymentMethods'));
    }

    public function testAttachPaymentMethodMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'attachPaymentMethod'));
    }

    public function testDetachPaymentMethodMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->paymentMethod, 'detachPaymentMethod'));
    }

    public function testCreatePaymentMethodWithoutTypeThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->paymentMethod->createPaymentMethod([]);
    }

    public function testCreatePaymentMethodWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->paymentMethod->createPaymentMethod(['type' => 'card']);
    }

    public function testAttachPaymentMethodWithoutCustomerThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->paymentMethod->attachPaymentMethod('pm_test', []);
    }

    public function testAttachPaymentMethodWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->paymentMethod->attachPaymentMethod('pm_test', ['customer' => 'cus_test']);
    }

    public function testRetrievePaymentMethodWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->paymentMethod->retrievePaymentMethod('pm_test');
    }

    public function testListPaymentMethodsWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->paymentMethod->listPaymentMethods();
    }

    public function testDetachPaymentMethodWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->paymentMethod->detachPaymentMethod('pm_test');
    }
}
