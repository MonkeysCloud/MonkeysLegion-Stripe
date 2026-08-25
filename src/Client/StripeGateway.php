<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\StripeGatewayInterface;
use Stripe\Collection;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\SearchResult;

class StripeGateway extends StripeWrapper implements StripeGatewayInterface
{
    public function createPaymentIntent(int $amount, string $currency = 'usd', bool $automatic_payment_methods = true): PaymentIntent
    {
        return $this->handle(function () use ($amount, $currency, $automatic_payment_methods) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->create([
                'amount' => $amount,
                'currency' => $currency,
                'automatic_payment_methods' => ['enabled' => $automatic_payment_methods],
            ]);
        }, 'paymentIntents', 'create', ['amount' => $amount, 'currency' => $currency]);
    }

    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->retrieve($paymentIntentId);
        }, 'paymentIntents', 'retrieve', ['id' => $paymentIntentId]);
    }

    public function confirmPaymentIntent(string $paymentIntentId, array $options = []): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId, $options) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->confirm($paymentIntentId, $options ?: null);
        }, 'paymentIntents', 'confirm', ['id' => $paymentIntentId]);
    }

    public function cancelPaymentIntent(string $paymentIntentId): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->cancel($paymentIntentId);
        }, 'paymentIntents', 'cancel', ['id' => $paymentIntentId]);
    }

    public function capturePaymentIntent(string $paymentIntentId): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->capture($paymentIntentId);
        }, 'paymentIntents', 'capture', ['id' => $paymentIntentId]);
    }

    public function refundPaymentIntent(string $paymentIntentId, array $options = []): Refund
    {
        return $this->handle(function () use ($paymentIntentId, $options) {
            $this->ensureStripeClient();
            $params = ['payment_intent' => $paymentIntentId];
            if (!empty($options)) {
                $params = \array_merge($params, $options);
            }
            return $this->stripe->refunds->create($params);
        }, 'refunds', 'create', ['payment_intent' => $paymentIntentId]);
    }

    public function listPaymentIntent(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->all($params ?: null);
        }, 'paymentIntents', 'list', $params);
    }

    public function updatePaymentIntent(string $paymentIntentId, array $params): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId, $params) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->update($paymentIntentId, $params ?: null);
        }, 'paymentIntents', 'update', \array_merge(['id' => $paymentIntentId], $params));
    }

    public function incrementAuthorization(string $paymentIntentId, int $amount): PaymentIntent
    {
        return $this->handle(function () use ($paymentIntentId, $amount) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->incrementAuthorization($paymentIntentId, ['amount' => $amount]);
        }, 'paymentIntents', 'incrementAuthorization', ['id' => $paymentIntentId, 'amount' => $amount]);
    }

    public function searchPaymentIntent(array $params): SearchResult
    {
        if (empty($params['query'])) {
            throw new \InvalidArgumentException('The "query" parameter is required for searching PaymentIntents.');
        }

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();
            return $this->stripe->paymentIntents->search($params);
        }, 'paymentIntents', 'search', $params);
    }

    public function isValidPaymentIntent(string $paymentIntentId): bool
    {
        return $this->handle(function () use ($paymentIntentId) {
            $this->ensureStripeClient();
            $paymentIntent = $this->stripe->paymentIntents->retrieve($paymentIntentId);
            return \in_array($paymentIntent->status, ['succeeded', 'requires_capture'], true);
        }, 'paymentIntents', 'retrieve', ['id' => $paymentIntentId]);
    }
}
