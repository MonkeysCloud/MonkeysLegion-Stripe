<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Storage;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\IdempotencyKeyInterface;
use Ramsey\Uuid\Uuid;

/**
 * Manages idempotency keys for Stripe API requests.
 *
 * Keys are stored in the database with a TTL and can be used
 * to prevent duplicate API requests.
 */
class IdempotencyKeyManager implements IdempotencyKeyInterface
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private ?LoggerInterface $logger = null,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
    }

    /**
     * {@inheritdoc}
     */
    public function generateKey(): string
    {
        return Uuid::uuid4()->toString();
    }

    /**
     * {@inheritdoc}
     */
    public function isKeyUsed(string $key): bool
    {
        $result = $this->connection->query(
            'SELECT 1 FROM stripe_idempotency_keys WHERE key_value = :key AND expires_at > NOW()',
            ['key' => $key],
        );

        return (bool) $result->fetchColumn();
    }

    /**
     * {@inheritdoc}
     */
    public function markKeyUsed(string $key, int $ttl = 86400): void
    {
        try {
            $this->connection->query(
                'INSERT INTO stripe_idempotency_keys (key_value, created_at, expires_at) VALUES (:key, NOW(), DATE_ADD(NOW(), INTERVAL :ttl SECOND)) ON DUPLICATE KEY UPDATE expires_at = DATE_ADD(NOW(), INTERVAL :ttl SECOND)',
                ['key' => $key, 'ttl' => $ttl],
            );

            $this->logger->debug('IdempotencyKeyManager: Key marked as used', [
                'key' => $key,
                'ttl' => $ttl,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('IdempotencyKeyManager: Failed to mark key as used', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function removeKey(string $key): void
    {
        $this->connection->query(
            'DELETE FROM stripe_idempotency_keys WHERE key_value = :key',
            ['key' => $key],
        );

        $this->logger->debug('IdempotencyKeyManager: Key removed', ['key' => $key]);
    }

    /**
     * {@inheritdoc}
     */
    public function cleanup(): int
    {
        $result = $this->connection->query(
            'DELETE FROM stripe_idempotency_keys WHERE expires_at <= NOW()',
        );

        $deleted = $result->rowCount();

        $this->logger->debug('IdempotencyKeyManager: Cleanup completed', [
            'deleted' => $deleted,
        ]);

        return $deleted;
    }

    /**
     * {@inheritdoc}
     */
    public function getUsedKeys(): array
    {
        $result = $this->connection->query(
            'SELECT key_value FROM stripe_idempotency_keys WHERE expires_at > NOW()',
        );

        return \array_column($result->fetchAll(\PDO::FETCH_ASSOC), 'key_value');
    }

    /**
     * Get the database table creation SQL.
     */
    public static function getCreateTableSQL(): string
    {
        return <<<'SQL'
            CREATE TABLE IF NOT EXISTS stripe_idempotency_keys (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                key_value VARCHAR(36) NOT NULL,
                created_at DATETIME NOT NULL,
                expires_at DATETIME NOT NULL,
                UNIQUE KEY idx_key_value (key_value),
                INDEX idx_expires_at (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
    }
}
