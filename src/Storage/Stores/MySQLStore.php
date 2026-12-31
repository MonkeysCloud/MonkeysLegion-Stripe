<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage\Stores;

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Database\Types\DatabaseDriver;
use Psr\Log\LoggerInterface;

class MySQLStore extends AbstractStore
{
    public function __construct(
        ConnectionManagerInterface $manager,
        string $tableName = 'idempotency_store',
        private readonly ?LoggerInterface $logger = null,
    ) {
        parent::__construct($manager, $tableName);
        if ($manager->write($this->queryBuilder->connectionName)->getDriver() !== DatabaseDriver::MySQL) {
            throw new \InvalidArgumentException('MySQL webhook storage requires a MySQL connection.');
        }

        $this->createTable('id INT AUTO_INCREMENT PRIMARY KEY,
            event_id VARCHAR(255) NOT NULL UNIQUE,
            data JSON NOT NULL,
            expiry DATETIME DEFAULT NULL,
            processed_at DATETIME DEFAULT NULL');
    }

    public function markAsProcessed(string $eventId, ?int $ttl = null, array $eventData = []): void
    {
        $insertId = $this->table()->insert($this->eventRow($eventId, $ttl, $eventData));
        if ($insertId === false) {
            $this->logger?->error('Failed to obtain the inserted idempotency record ID.', ['event_id' => $eventId]);
        } else {
            $this->logger?->info('Inserted idempotency record.', ['id' => $insertId, 'event_id' => $eventId]);
        }
    }
}
