<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage\Stores;

use MonkeysLegion\Database\Config\{DatabaseConfig, DsnConfig};
use MonkeysLegion\Database\Connection\Connection;
use MonkeysLegion\Database\Types\DatabaseDriver;
use MonkeysLegion\Stripe\Interface\IdempotencyStoreInterface;

class SQLiteStore extends AbstractStore implements IdempotencyStoreInterface
{
    /**
     * @param string $tableName Table name for idempotency storage
     * @param string|null $filePath Path to SQLite file. Use ':memory:' for in-memory DB.
     *                              Use 'shared' for shared in-memory cache.
     */
    public function __construct(string $tableName = 'idempotency_store', ?string $filePath = null)
    {
        if ($filePath === 'shared') {
            // Shared in-memory cache accessible across multiple connections
            $dsn = 'sqlite:file::memory:?cache=shared';
        } elseif ($filePath === null || $filePath === ':memory:') {
            // Pure in-memory DB, unique per connection
            $dsn = 'sqlite::memory:';
        } else {
            // Persistent file-based SQLite
            $dsn = 'sqlite:' . $filePath;
        }

        // Create a connection using the new Database package
        $config = new DatabaseConfig(
            name: 'stripe_idempotency',
            driver: DatabaseDriver::SQLite,
            dsn: new DsnConfig(
                driver: DatabaseDriver::SQLite,
                file: $filePath ?? ':memory:',
            ),
            username: null,
            password: null,
        );

        $this->connection = new Connection($config);
        $this->connection->connect();

        $this->tableName = $tableName;
        $this->createTable();
    }

    public function isProcessed(string $eventId): bool
    {
        $stmt = $this->connection->query(
            "SELECT * FROM `{$this->tableName}` WHERE `event_id` = :event_id AND (`expiry` IS NULL OR `expiry` > :now)",
            [':event_id' => $eventId, ':now' => \date('Y-m-d H:i:s')],
        );

        return $stmt->fetch() !== false;
    }

    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void
    {
        $expiry = $ttl ? \date('Y-m-d H:i:s', \time() + $ttl) : null;
        $data = \json_encode($eventData, \JSON_THROW_ON_ERROR);

        // Try insert first, then update if it fails (duplicate key)
        try {
            $this->connection->execute(
                "INSERT INTO `{$this->tableName}` (`event_id`, `data`, `expiry`, `processed_at`)
                 VALUES (:event_id, :data, :expiry, :processed_at)",
                [
                    ':event_id' => $eventId,
                    ':data' => $data,
                    ':expiry' => $expiry,
                    ':processed_at' => \date('Y-m-d H:i:s'),
                ],
            );
        } catch (\Throwable) {
            // Duplicate key — update instead
            $this->connection->execute(
                "UPDATE `{$this->tableName}`
                 SET `data` = :data, `expiry` = :expiry, `processed_at` = :processed_at
                 WHERE `event_id` = :event_id",
                [
                    ':event_id' => $eventId,
                    ':data' => $data,
                    ':expiry' => $expiry,
                    ':processed_at' => \date('Y-m-d H:i:s'),
                ],
            );
        }
    }

    public function removeEvent(string $eventId): void
    {
        $this->connection->execute(
            "DELETE FROM `{$this->tableName}` WHERE `event_id` = :event_id",
            [':event_id' => $eventId],
        );
    }

    public function clearAll(): void
    {
        $this->connection->execute("DELETE FROM `{$this->tableName}`");
    }

    public function cleanupExpired(): void
    {
        $this->connection->execute(
            "DELETE FROM `{$this->tableName}` WHERE `expiry` IS NOT NULL AND `expiry` < :now",
            [':now' => \date('Y-m-d H:i:s')],
        );
    }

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
