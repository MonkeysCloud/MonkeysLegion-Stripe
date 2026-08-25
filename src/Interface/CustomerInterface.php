<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\Customer;
use Stripe\SearchResult;

/**
 * Contract for Stripe Customer operations.
 */
interface CustomerInterface
{
    /**
     * Create a new Customer.
     *
     * @param array<string, mixed> $params Customer parameters (email, name, metadata, etc.)
     */
    public function createCustomer(array $params = []): Customer;

    /**
     * Retrieve a Customer by ID.
     */
    public function retrieveCustomer(string $customerId): Customer;

    /**
     * Update a Customer.
     *
     * @param string $customerId The Customer ID.
     * @param array<string, mixed> $params Parameters to update.
     */
    public function updateCustomer(string $customerId, array $params): Customer;

    /**
     * Delete a Customer.
     */
    public function deleteCustomer(string $customerId): Customer;

    /**
     * List all Customers.
     *
     * @param array<string, mixed> $params Optional filtering parameters.
     */
    public function listCustomers(array $params = []): Collection;

    /**
     * Search for Customers.
     *
     * @param array<string, mixed> $params Search parameters with 'query' key.
     */
    public function searchCustomers(array $params): SearchResult;

    /**
     * List payment methods for a Customer.
     *
     * @param string $customerId The Customer ID.
     * @param array<string, mixed> $params Optional filtering parameters.
     */
    public function listCustomerPaymentMethods(string $customerId, array $params = []): Collection;

    /**
     * Validate if a Customer exists and is active.
     */
    public function isValidCustomer(string $customerId): bool;
}
