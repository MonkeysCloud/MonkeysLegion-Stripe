<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\InvoiceInterface;
use Stripe\Collection;
use Stripe\Invoice as StripeInvoice;
use Stripe\SearchResult;

class Invoice extends StripeWrapper implements InvoiceInterface
{
    public function createInvoice(array $params = []): StripeInvoice
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->create($params ?: null);
        }, 'invoices', 'create', $params);
    }

    public function retrieveInvoice(string $invoiceId): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->retrieve($invoiceId);
        }, 'invoices', 'retrieve', ['id' => $invoiceId]);
    }

    public function updateInvoice(string $invoiceId, array $params): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->update($invoiceId, $params);
        }, 'invoices', 'update', \array_merge(['id' => $invoiceId], $params));
    }

    public function deleteInvoice(string $invoiceId): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->delete($invoiceId);
        }, 'invoices', 'delete', ['id' => $invoiceId]);
    }

    public function listInvoices(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->all($params ?: null);
        }, 'invoices', 'list', $params);
    }

    public function searchInvoices(array $params): SearchResult
    {
        if (empty($params['query'])) {
            throw new \InvalidArgumentException('The "query" parameter is required for searching Invoices.');
        }

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->search($params);
        }, 'invoices', 'search', $params);
    }

    public function finalizeInvoice(string $invoiceId, array $params = []): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->finalizeInvoice($invoiceId, $params ?: null);
        }, 'invoices', 'finalize', \array_merge(['id' => $invoiceId], $params));
    }

    public function payInvoice(string $invoiceId, array $params = []): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->pay($invoiceId, $params ?: null);
        }, 'invoices', 'pay', \array_merge(['id' => $invoiceId], $params));
    }

    public function voidInvoice(string $invoiceId): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->voidInvoice($invoiceId);
        }, 'invoices', 'void', ['id' => $invoiceId]);
    }

    public function sendInvoice(string $invoiceId, array $params = []): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->sendInvoice($invoiceId, $params ?: null);
        }, 'invoices', 'send', \array_merge(['id' => $invoiceId], $params));
    }

    public function markUncollectible(string $invoiceId): StripeInvoice
    {
        return $this->handle(function () use ($invoiceId) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->markUncollectible($invoiceId);
        }, 'invoices', 'markUncollectible', ['id' => $invoiceId]);
    }

    public function getInvoiceLines(string $invoiceId, array $params = []): Collection
    {
        return $this->handle(function () use ($invoiceId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->allLines($invoiceId, $params ?: null);
        }, 'invoices', 'lines', \array_merge(['id' => $invoiceId], $params));
    }

    public function createInvoicePreview(array $params): StripeInvoice
    {
        $this->validateRequired($params, ['customer']);

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->invoices->createPreview($params);
        }, 'invoices', 'preview', $params);
    }
}
