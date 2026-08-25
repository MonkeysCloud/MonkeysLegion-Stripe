<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\IdempotencyStoreInterface;
use MonkeysLegion\Stripe\Storage\Stores\InMemoryStore;
use MonkeysLegion\Stripe\Storage\Stores\MySQLStore;
use MonkeysLegion\Stripe\Storage\Stores\SQLiteStore;

/**
 * Composite idempotency store that selects the appropriate backend
 * based on the application environment.
 */
class MemoryIdempotencyStore implements IdempotencyStoreInterface
{
    private ?ConnectionInterface $connection;
    private IdempotencyStoreInterface $store;

    /**
     * Expects a ConnectionInterface to exist — the Database package must be
     * registered in the DI container before this provider runs.
     */
    public function __construct(
        ?ConnectionInterface $connection = null,
        ?LoggerInterface $logger = null,
        string $tableName = 'idempotency_store',
    ) {
        $this->connection = $connection;
        $appEnv = $_ENV['APP_ENV'] ?? 'dev';

        $this->store = match ($appEnv) {
            'prod', 'production' => new MySQLStore($connection, $tableName, $logger),
            'test', 'testing' => new SQLiteStore($tableName),
            default => new InMemoryStore(),
        };
    }

    /**
     * Switch to MySQL-backed store at runtime.
     */
    public function useProdStore(string $tableName = 'idempotency_store', ?LoggerInterface $logger = null): void
    {
        $this->store = new MySQLStore($this->connection, $tableName, $logger);
    }

    /**
     * Switch to SQLite-backed store at runtime.
     */
    public function useLiteStore(string $tableName = 'idempotency_store'): void
    {
        $this->store = new SQLiteStore($tableName);
    }

    /**
     * Switch to in-memory store at runtime.
     */
    public function useMemoStore(): void
    {
        $this->store = new InMemoryStore();
    }

    /**
     * Get the underlying store implementation.
     */
    public function getStore(): IdempotencyStoreInterface
    {
        return $this->store;
    }

    /**
     * Set a custom store implementation.
     */
    public function setStore(IdempotencyStoreInterface $store): void
    {
        $this->store = $store;
    }

    /**
     * {@inheritdoc}
     */
    public function isProcessed(string $eventId): bool
    {
        return $this->store->isProcessed($eventId);
    }

    /**
     * {@inheritdoc}
     */
    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void
    {
        $this->store->markAsProcessed($eventId, $ttl, $eventData);
    }

    /**
     * {@inheritdoc}
     */
    public function removeEvent(string $eventId): void
    {
        $this->store->removeEvent($eventId);
    }

    /**
     * {@inheritdoc}
     */
    public function clearAll(): void
    {
        $this->store->clearAll();
    }

    /**
     * {@inheritdoc}
     */
    public function cleanupExpired(): void
    {
        $this->store->cleanupExpired();
    }

    /**
     * {@inheritdoc}
     */
    public function getAllEvents(): array
    {
        return $this->store->getAllEvents();
    }
}
