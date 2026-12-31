<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage\Stores;

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Query\Query\QueryBuilder;
use MonkeysLegion\Stripe\Interface\IdempotencyStoreInterface;

abstract class AbstractStore implements IdempotencyStoreInterface
{
    protected readonly QueryBuilder $queryBuilder;

    protected function __construct(
        protected readonly ConnectionManagerInterface $manager,
        protected readonly string $tableName,
    ) {
        if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $tableName)) {
            throw new \InvalidArgumentException('Invalid idempotency table name.');
        }

        $this->queryBuilder = new QueryBuilder($manager);
    }

    protected function table(): QueryBuilder
    {
        return $this->queryBuilder->newQuery()->from($this->tableName);
    }

    protected function createTable(string $columns): void
    {
        $this->manager->write($this->queryBuilder->connectionName)
            ->execute("CREATE TABLE IF NOT EXISTS `$this->tableName` ($columns)");
    }

    public function isProcessed(string $eventId): bool
    {
        // A read replica may not have received a recent insert yet.
        $row = $this->manager->write($this->queryBuilder->connectionName)->query(
            "SELECT expiry FROM `$this->tableName` WHERE event_id = :event_id",
            ['event_id' => $eventId],
        )->fetch(\PDO::FETCH_ASSOC);

        return $row !== false && ($row['expiry'] === null || strtotime($row['expiry']) > time());
    }

    /** @param array<string, mixed> $eventData */
    protected function eventRow(string $eventId, ?int $ttl, array $eventData): array
    {
        return [
            'event_id' => $eventId,
            'processed_at' => date('Y-m-d H:i:s'),
            'expiry' => $ttl ? date('Y-m-d H:i:s', time() + $ttl) : null,
            'data' => json_encode($eventData, JSON_THROW_ON_ERROR),
        ];
    }

    public function removeEvent(string $eventId): void
    {
        $this->table()->where('event_id', '=', $eventId)->delete();
    }

    public function clearAll(): void
    {
        $this->table()->delete();
    }

    public function cleanupExpired(): void
    {
        $this->table()->where('expiry', '<=', date('Y-m-d H:i:s'))->delete();
    }

    public function getAllEvents(): array
    {
        $events = [];
        foreach ($this->table()->select(['data'])->whereNotNull('data')->get() as $row) {
            $data = json_decode($row['data'], true);
            if (is_array($data)) {
                $events[] = $data;
            }
        }

        return $events;
    }
}
