<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\PaymentMethodInterface;
use Stripe\Collection;
use Stripe\PaymentMethod as StripePaymentMethod;

class PaymentMethod extends StripeWrapper implements PaymentMethodInterface
{
    public function createPaymentMethod(array $params): StripePaymentMethod
    {
        $this->validateRequired($params, ['type']);

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->create($params);
        }, 'paymentMethods', 'create', $params);
    }

    public function retrievePaymentMethod(string $paymentMethodId): StripePaymentMethod
    {
        return $this->handle(function () use ($paymentMethodId) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->retrieve($paymentMethodId);
        }, 'paymentMethods', 'retrieve', ['id' => $paymentMethodId]);
    }

    public function updatePaymentMethod(string $paymentMethodId, array $params): StripePaymentMethod
    {
        return $this->handle(function () use ($paymentMethodId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->update($paymentMethodId, $params);
        }, 'paymentMethods', 'update', \array_merge(['id' => $paymentMethodId], $params));
    }

    public function listPaymentMethods(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->all($params ?: null);
        }, 'paymentMethods', 'list', $params);
    }

    public function attachPaymentMethod(string $paymentMethodId, array $params): StripePaymentMethod
    {
        $this->validateRequired($params, ['customer']);

        return $this->handle(function () use ($paymentMethodId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->attach($paymentMethodId, $params);
        }, 'paymentMethods', 'attach', \array_merge(['id' => $paymentMethodId], $params));
    }

    public function detachPaymentMethod(string $paymentMethodId): StripePaymentMethod
    {
        return $this->handle(function () use ($paymentMethodId) {
            $this->ensureStripeClient();

            return $this->stripe->paymentMethods->detach($paymentMethodId);
        }, 'paymentMethods', 'detach', ['id' => $paymentMethodId]);
    }
}
