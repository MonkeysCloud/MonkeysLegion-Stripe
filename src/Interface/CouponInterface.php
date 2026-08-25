<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\Coupon;

interface CouponInterface
{
    public function createCoupon(array $params = []): Coupon;

    public function retrieveCoupon(string $couponId): Coupon;

    public function updateCoupon(string $couponId, array $params): Coupon;

    public function deleteCoupon(string $couponId): Coupon;

    public function listCoupons(array $params = []): Collection;
}
