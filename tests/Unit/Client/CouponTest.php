<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\Coupon;
use MonkeysLegion\Stripe\Interface\CouponInterface;
use PHPUnit\Framework\TestCase;

class CouponTest extends TestCase
{
    private Coupon $coupon;

    protected function setUp(): void
    {
        $this->coupon = new Coupon([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(Coupon::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(CouponInterface::class, $this->coupon);
    }

    public function testCreateCouponMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->coupon, 'createCoupon'));
    }

    public function testRetrieveCouponMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->coupon, 'retrieveCoupon'));
    }

    public function testUpdateCouponMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->coupon, 'updateCoupon'));
    }

    public function testDeleteCouponMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->coupon, 'deleteCoupon'));
    }

    public function testListCouponsMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->coupon, 'listCoupons'));
    }

    public function testCreateCouponWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->coupon->createCoupon();
    }

    public function testRetrieveCouponWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->coupon->retrieveCoupon('co_test');
    }

    public function testListCouponsWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->coupon->listCoupons();
    }
}
