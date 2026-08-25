<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\Invoice;
use MonkeysLegion\Stripe\Interface\InvoiceInterface;
use PHPUnit\Framework\TestCase;

class InvoiceTest extends TestCase
{
    private Invoice $invoice;

    protected function setUp(): void
    {
        $this->invoice = new Invoice([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(Invoice::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(InvoiceInterface::class, $this->invoice);
    }

    public function testCreateInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'createInvoice'));
    }

    public function testRetrieveInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'retrieveInvoice'));
    }

    public function testUpdateInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'updateInvoice'));
    }

    public function testDeleteInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'deleteInvoice'));
    }

    public function testListInvoicesMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'listInvoices'));
    }

    public function testSearchInvoicesMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'searchInvoices'));
    }

    public function testFinalizeInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'finalizeInvoice'));
    }

    public function testPayInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'payInvoice'));
    }

    public function testVoidInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'voidInvoice'));
    }

    public function testSendInvoiceMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'sendInvoice'));
    }

    public function testMarkUncollectibleMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'markUncollectible'));
    }

    public function testGetInvoiceLinesMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'getInvoiceLines'));
    }

    public function testCreateInvoicePreviewMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->invoice, 'createInvoicePreview'));
    }

    public function testCreateInvoiceWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->createInvoice();
    }

    public function testSearchInvoicesWithoutQueryThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->invoice->searchInvoices([]);
    }

    public function testSearchInvoicesWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->searchInvoices(['query' => 'status:"open"']);
    }

    public function testCreateInvoicePreviewWithoutCustomerThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->invoice->createInvoicePreview([]);
    }

    public function testCreateInvoicePreviewWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->createInvoicePreview(['customer' => 'cus_test']);
    }

    public function testRetrieveInvoiceWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->retrieveInvoice('in_test');
    }

    public function testListInvoicesWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->listInvoices();
    }

    public function testPayInvoiceWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->payInvoice('in_test');
    }

    public function testVoidInvoiceWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->invoice->voidInvoice('in_test');
    }
}
