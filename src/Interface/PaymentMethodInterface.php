<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\PaymentMethod;

interface PaymentMethodInterface
{
    public function createPaymentMethod(array $params): PaymentMethod;

    public function retrievePaymentMethod(string $paymentMethodId): PaymentMethod;

    public function updatePaymentMethod(string $paymentMethodId, array $params): PaymentMethod;

    public function listPaymentMethods(array $params = []): Collection;

    public function attachPaymentMethod(string $paymentMethodId, array $params): PaymentMethod;

    public function detachPaymentMethod(string $paymentMethodId): PaymentMethod;
}
