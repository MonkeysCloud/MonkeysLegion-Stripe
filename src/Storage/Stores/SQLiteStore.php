<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage\Stores;

use MonkeysLegion\Database\Connection\ConnectionManager;

class SQLiteStore extends AbstractStore
{
    /**
     * @param string|null $filePath SQLite file path, ':memory:' (default), or 'shared' for shared memory.
     */
    public function __construct(string $tableName = 'idempotency_store', ?string $filePath = null)
    {
        $manager = ConnectionManager::fromArray([
            'sqlite' => [
                'driver' => 'sqlite',
                'file' => $filePath === 'shared' ? 'file::memory:?cache=shared' : $filePath,
                'memory' => $filePath === null || $filePath === ':memory:',
            ],
        ]);

        parent::__construct($manager, $tableName);
        $this->createTable('id INTEGER PRIMARY KEY,
            event_id TEXT NOT NULL UNIQUE,
            data TEXT NOT NULL CHECK (json_valid(data)),
            expiry DATETIME DEFAULT NULL,
            processed_at DATETIME DEFAULT NULL');
    }

    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void
    {
        $this->table()->upsert(
            $this->eventRow($eventId, $ttl, $eventData),
            ['processed_at', 'expiry', 'data'],
            'event_id',
        );
    }
}
