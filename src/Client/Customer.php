<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\CustomerInterface;
use Stripe\Collection;
use Stripe\Customer as StripeCustomer;
use Stripe\SearchResult;

/**
 * Stripe Customer operations.
 */
class Customer extends StripeWrapper implements CustomerInterface
{
    /**
     * {@inheritdoc}
     */
    public function createCustomer(array $params = []): StripeCustomer
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->create($params ?: null);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function retrieveCustomer(string $customerId): StripeCustomer
    {
        return $this->handle(function () use ($customerId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->retrieve($customerId);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function updateCustomer(string $customerId, array $params): StripeCustomer
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->update($customerId, $params);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function deleteCustomer(string $customerId): StripeCustomer
    {
        return $this->handle(function () use ($customerId) {
            $this->ensureStripeClient();

            return $this->stripe->customers->delete($customerId);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function listCustomers(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->all($params ?: null);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function searchCustomers(array $params): SearchResult
    {
        if (empty($params['query'])) {
            throw new \InvalidArgumentException('The "query" parameter is required for searching Customers.');
        }

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->search($params);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function listCustomerPaymentMethods(string $customerId, array $params = []): Collection
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->customers->allPaymentMethods($customerId, $params ?: null);
        });
    }

    /**
     * {@inheritdoc}
     */
    public function isValidCustomer(string $customerId): bool
    {
        return $this->handle(function () use ($customerId) {
            $this->ensureStripeClient();

            $customer = $this->stripe->customers->retrieve($customerId);

            // A customer is valid if it exists and is not deleted
            return $customer->id !== null && empty($customer->deleted);
        });
    }
}
