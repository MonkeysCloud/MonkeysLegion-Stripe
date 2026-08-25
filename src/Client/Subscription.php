<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\SubscriptionInterface;

class Subscription extends StripeWrapper implements SubscriptionInterface
{
    public function createSubscription(string $customerId, string $priceId, array $options = []): \Stripe\Subscription
    {
        return $this->handle(function () use ($customerId, $priceId, $options) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->create(\array_merge([
                'customer' => $customerId,
                'items' => [['price' => $priceId]],
            ], $options));
        }, 'subscriptions', 'create', ['customer' => $customerId, 'price' => $priceId]);
    }

    public function retrieveSubscription(string $subscriptionId, array $options = []): \Stripe\Subscription
    {
        return $this->handle(function () use ($subscriptionId, $options) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->retrieve($subscriptionId, $options);
        }, 'subscriptions', 'retrieve', ['id' => $subscriptionId]);
    }

    public function updateSubscription(string $subscriptionId, array $params): \Stripe\Subscription
    {
        return $this->handle(function () use ($subscriptionId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->update($subscriptionId, $params);
        }, 'subscriptions', 'update', \array_merge(['id' => $subscriptionId], $params));
    }

    public function cancelSubscription(string $subscriptionId, array $options = []): \Stripe\Subscription
    {
        return $this->handle(function () use ($subscriptionId, $options) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->cancel($subscriptionId, $options);
        }, 'subscriptions', 'cancel', ['id' => $subscriptionId]);
    }

    public function listSubscriptions(string $customerId, array $params = []): \Stripe\Collection
    {
        return $this->handle(function () use ($customerId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->all(\array_merge(['customer' => $customerId], $params));
        }, 'subscriptions', 'list', \array_merge(['customer' => $customerId], $params));
    }

    public function resumeSubscription(string $subscriptionId, array $params = []): \Stripe\Subscription
    {
        return $this->handle(function () use ($subscriptionId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->update($subscriptionId, \array_merge(['pause_collection' => null], $params));
        }, 'subscriptions', 'resume', \array_merge(['id' => $subscriptionId], $params));
    }

    public function searchSubscriptions(array $params): \Stripe\SearchResult
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();
            return $this->stripe->subscriptions->search($params);
        }, 'subscriptions', 'search', $params);
    }
}
