<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\CouponInterface;
use Stripe\Collection;
use Stripe\Coupon as StripeCoupon;

class Coupon extends StripeWrapper implements CouponInterface
{
    public function createCoupon(array $params = []): StripeCoupon
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->coupons->create($params ?: null);
        }, 'coupons', 'create', $params);
    }

    public function retrieveCoupon(string $couponId): StripeCoupon
    {
        return $this->handle(function () use ($couponId) {
            $this->ensureStripeClient();

            return $this->stripe->coupons->retrieve($couponId);
        }, 'coupons', 'retrieve', ['id' => $couponId]);
    }

    public function updateCoupon(string $couponId, array $params): StripeCoupon
    {
        return $this->handle(function () use ($couponId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->coupons->update($couponId, $params);
        }, 'coupons', 'update', \array_merge(['id' => $couponId], $params));
    }

    public function deleteCoupon(string $couponId): StripeCoupon
    {
        return $this->handle(function () use ($couponId) {
            $this->ensureStripeClient();

            return $this->stripe->coupons->delete($couponId);
        }, 'coupons', 'delete', ['id' => $couponId]);
    }

    public function listCoupons(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->coupons->all($params ?: null);
        }, 'coupons', 'list', $params);
    }
}
