<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Client;

use MonkeysLegion\Stripe\Interface\PromotionCodeInterface;
use Stripe\Collection;
use Stripe\PromotionCode as StripePromotionCode;

class PromotionCode extends StripeWrapper implements PromotionCodeInterface
{
    public function createPromotionCode(array $params): StripePromotionCode
    {
        $this->validateRequired($params, ['coupon']);

        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->promotionCodes->create($params);
        }, 'promotionCodes', 'create', $params);
    }

    public function retrievePromotionCode(string $promotionCodeId): StripePromotionCode
    {
        return $this->handle(function () use ($promotionCodeId) {
            $this->ensureStripeClient();

            return $this->stripe->promotionCodes->retrieve($promotionCodeId);
        }, 'promotionCodes', 'retrieve', ['id' => $promotionCodeId]);
    }

    public function updatePromotionCode(string $promotionCodeId, array $params): StripePromotionCode
    {
        return $this->handle(function () use ($promotionCodeId, $params) {
            $this->ensureStripeClient();

            return $this->stripe->promotionCodes->update($promotionCodeId, $params);
        }, 'promotionCodes', 'update', \array_merge(['id' => $promotionCodeId], $params));
    }

    public function listPromotionCodes(array $params = []): Collection
    {
        return $this->handle(function () use ($params) {
            $this->ensureStripeClient();

            return $this->stripe->promotionCodes->all($params ?: null);
        }, 'promotionCodes', 'list', $params);
    }
}
