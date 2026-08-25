<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

use Stripe\Collection;
use Stripe\PromotionCode;

interface PromotionCodeInterface
{
    public function createPromotionCode(array $params): PromotionCode;

    public function retrievePromotionCode(string $promotionCodeId): PromotionCode;

    public function updatePromotionCode(string $promotionCodeId, array $params): PromotionCode;

    public function listPromotionCodes(array $params = []): Collection;
}
