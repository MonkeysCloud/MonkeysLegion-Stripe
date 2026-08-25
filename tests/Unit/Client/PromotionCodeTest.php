<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use MonkeysLegion\Stripe\Client\PromotionCode;
use MonkeysLegion\Stripe\Interface\PromotionCodeInterface;
use PHPUnit\Framework\TestCase;

class PromotionCodeTest extends TestCase
{
    private PromotionCode $promotionCode;

    protected function setUp(): void
    {
        $this->promotionCode = new PromotionCode([], true);
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(PromotionCode::class));
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(PromotionCodeInterface::class, $this->promotionCode);
    }

    public function testCreatePromotionCodeMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->promotionCode, 'createPromotionCode'));
    }

    public function testRetrievePromotionCodeMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->promotionCode, 'retrievePromotionCode'));
    }

    public function testUpdatePromotionCodeMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->promotionCode, 'updatePromotionCode'));
    }

    public function testListPromotionCodesMethodExists(): void
    {
        $this->assertTrue(\method_exists($this->promotionCode, 'listPromotionCodes'));
    }

    public function testCreatePromotionCodeWithoutCouponThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->promotionCode->createPromotionCode([]);
    }

    public function testCreatePromotionCodeWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->promotionCode->createPromotionCode(['coupon' => 'co_test']);
    }

    public function testRetrievePromotionCodeWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->promotionCode->retrievePromotionCode('promo_test');
    }

    public function testListPromotionCodesWithoutClientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->promotionCode->listPromotionCodes();
    }
}
