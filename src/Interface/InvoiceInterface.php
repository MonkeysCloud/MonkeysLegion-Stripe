<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\Invoice;
use Stripe\SearchResult;

interface InvoiceInterface
{
    public function createInvoice(array $params = []): Invoice;

    public function retrieveInvoice(string $invoiceId): Invoice;

    public function updateInvoice(string $invoiceId, array $params): Invoice;

    public function deleteInvoice(string $invoiceId): Invoice;

    public function listInvoices(array $params = []): Collection;

    public function searchInvoices(array $params): SearchResult;

    public function finalizeInvoice(string $invoiceId, array $params = []): Invoice;

    public function payInvoice(string $invoiceId, array $params = []): Invoice;

    public function voidInvoice(string $invoiceId): Invoice;

    public function sendInvoice(string $invoiceId, array $params = []): Invoice;

    public function markUncollectible(string $invoiceId): Invoice;

    public function getInvoiceLines(string $invoiceId, array $params = []): Collection;

    public function createInvoicePreview(array $params): Invoice;
}
