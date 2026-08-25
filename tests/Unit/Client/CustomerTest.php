<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Client\Customer;
use MonkeysLegion\Stripe\Tests\TestCase;
use Stripe\StripeClient;

class CustomerTest extends TestCase
{
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $loggerStub = $this->createStub(LoggerInterface::class);

        // Use real StripeClient with fake key - tests validation logic only
        $stripeClient = new StripeClient('sk_test_fake_key');

        $this->customer = new Customer([$stripeClient], true, $loggerStub);
    }

    public function testCreateCustomerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'createCustomer'));
    }

    public function testRetrieveCustomerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'retrieveCustomer'));
    }

    public function testUpdateCustomerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'updateCustomer'));
    }

    public function testDeleteCustomerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'deleteCustomer'));
    }

    public function testListCustomersMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'listCustomers'));
    }

    public function testSearchCustomersMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'searchCustomers'));
    }

    public function testListCustomerPaymentMethodsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'listCustomerPaymentMethods'));
    }

    public function testIsValidCustomerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'isValidCustomer'));
    }

    public function testSearchCustomersWithoutQueryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "query" parameter is required');

        $this->customer->searchCustomers([]);
    }

    public function testSearchCustomersWithEmptyQueryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "query" parameter is required');

        $this->customer->searchCustomers(['query' => '']);
    }

    public function testSetTestModeMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'setTestMode'));
    }

    public function testGetStripeClientMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'getStripeClient'));
    }

    public function testSetLoggerMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->customer, 'setLogger'));
    }
}
