<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage\Stores;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\IdempotencyStoreInterface;

class MySQLStore extends AbstractStore implements IdempotencyStoreInterface
{
    public function __construct(
        ConnectionInterface $connection,
        string $tableName = 'idempotency_store',
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->connection = $connection;
        $this->tableName = $tableName;
        $this->createTable();
    }

    /**
     * Check if an event ID has been processed
     */
    public function isProcessed(string $eventId): bool
    {
        $stmt = $this->connection->query(
            "SELECT * FROM `{$this->tableName}` WHERE `event_id` = :event_id AND (`expiry` IS NULL OR `expiry` > NOW())",
            [':event_id' => $eventId],
        );

        return $stmt->fetch() !== false;
    }

    /**
     * Mark an event as processed with optional TTL
     *
     * @param string $eventId Stripe event ID
     * @param int|null $ttl Time-to-live for the event
     * @param array<string, mixed> $eventData Additional event data
     */
    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void
    {
        $expiry = $ttl ? \date('Y-m-d H:i:s', \time() + $ttl) : null;
        $data = \json_encode($eventData, \JSON_THROW_ON_ERROR);

        $sql = "INSERT INTO `{$this->tableName}` (`event_id`, `data`, `expiry`, `processed_at`)
                VALUES (:event_id, :data, :expiry, :processed_at)
                ON DUPLICATE KEY UPDATE
                    `data` = VALUES(`data`),
                    `expiry` = VALUES(`expiry`),
                    `processed_at` = VALUES(`processed_at`)";

        $params = [
            ':event_id' => $eventId,
            ':data' => $data,
            ':expiry' => $expiry,
            ':processed_at' => \date('Y-m-d H:i:s'),
        ];

        try {
            $this->connection->execute($sql, $params);
            $this->logger?->info("Inserted event into idempotency_store with event_id: {$eventId}");
        } catch (\Throwable $e) {
            $this->logger?->error('Failed to insert event into idempotency_store: ' . $e->getMessage());
        }
    }

    /**
     * Remove an event from the processed list
     */
    public function removeEvent(string $eventId): void
    {
        $this->connection->execute(
            "DELETE FROM `{$this->tableName}` WHERE `event_id` = :event_id",
            [':event_id' => $eventId],
        );
    }

    /**
     * Clear all processed events
     */
    public function clearAll(): void
    {
        $this->connection->execute("DELETE FROM `{$this->tableName}`");
    }

    /**
     * Clean up expired events
     */
    public function cleanupExpired(): void
    {
        $this->connection->execute(
            "DELETE FROM `{$this->tableName}` WHERE `expiry` IS NOT NULL AND `expiry` < NOW()",
        );
    }

    /**
     * Get all processed events (for demo/debugging purposes)
     *
     * @return array<int, mixed> List of processed events
     */
    public function getAllEvents(): array
    {
        $stmt = $this->connection->query(
            "SELECT `data` FROM `{$this->tableName}` WHERE `data` IS NOT NULL",
        );

        $events = [];
        while ($row = $stmt->fetch()) {
            $data = \is_string($row['data'] ?? null) ? \json_decode($row['data'], true) : null;
            if (\is_array($data)) {
                $events[] = $data;
            }
        }

        return $events;
    }
}
