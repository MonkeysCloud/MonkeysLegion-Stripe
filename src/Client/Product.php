<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\ProductInterface;

class Product extends StripeWrapper implements ProductInterface
{
    public function createProduct(array $params): \Stripe\Product
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();
            return $this->stripe->products->create($params);
        }, 'products', 'create', $params);
    }

    public function retrieveProduct(string $productId, array $params = []): \Stripe\Product
    {
        return $this->handle(function () use ($productId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->products->retrieve($productId, $params);
        }, 'products', 'retrieve', \array_merge(['id' => $productId], $params));
    }

    public function updateProduct(string $productId, array $params): \Stripe\Product
    {
        return $this->handle(function () use ($productId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->products->update($productId, $params);
        }, 'products', 'update', \array_merge(['id' => $productId], $params));
    }

    public function deleteProduct(string $productId, array $options = []): \Stripe\Product
    {
        return $this->handle(function () use ($productId, $options) {
            $this->ensureStripeClient();
            return $this->stripe->products->delete($productId, $options);
        }, 'products', 'delete', ['id' => $productId]);
    }

    public function listProducts(array $params = []): \Stripe\Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();
            return $this->stripe->products->all($params ?: null);
        }, 'products', 'list', $params);
    }

    public function searchProducts(string $query, array $params = []): \Stripe\SearchResult
    {
        return $this->handle(function () use ($query, $params) {
            $this->ensureStripeClient();
            return $this->stripe->products->search(\array_merge(['query' => $query], $params ?: []));
        }, 'products', 'search', \array_merge(['query' => $query], $params));
    }
}
