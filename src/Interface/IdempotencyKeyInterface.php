<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

interface IdempotencyKeyInterface
{
    /**
     * Generate a unique idempotency key.
     */
    public function generateKey(): string;

    /**
     * Check if an idempotency key has already been used.
     */
    public function isKeyUsed(string $key): bool;

    /**
     * Mark an idempotency key as used.
     *
     * @param string $key The idempotency key
     * @param int $ttl Time to live in seconds (default: 24 hours)
     */
    public function markKeyUsed(string $key, int $ttl = 86400): void;

    /**
     * Remove an idempotency key.
     */
    public function removeKey(string $key): void;

    /**
     * Clean up expired idempotency keys.
     */
    public function cleanup(): int;

    /**
     * Get all used idempotency keys.
     *
     * @return list<string>
     */
    public function getUsedKeys(): array;
}
