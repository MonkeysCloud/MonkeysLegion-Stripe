<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Interface;

interface IdempotencyStoreInterface
{
    /**
     * Check if an event has been processed
     *
     * @param string $eventId Stripe event ID
     */
    public function isProcessed(string $eventId): bool;

    /**
     * Mark an event as processed
     *
     * @param string $eventId Stripe event ID
     * @param int|null $ttl Time to live in seconds (optional)
     * @param array<string, mixed> $eventData Optional event data to store
     */
    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void;

    /**
     * Remove a specific event from processed list
     *
     * @param string $eventId Stripe event ID
     */
    public function removeEvent(string $eventId): void;

    /**
     * Clear all processed events
     */
    public function clearAll(): void;

    /**
     * Clean up expired events
     */
    public function cleanupExpired(): void;

    /**
     * Get all processed events (for demo/debugging purposes)
     *
     * @return array<int, mixed> List of processed events
     */
    public function getAllEvents(): array;
}
