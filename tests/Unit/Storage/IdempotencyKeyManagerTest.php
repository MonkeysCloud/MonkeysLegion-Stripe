<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Storage;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Storage\IdempotencyKeyManager;
use PHPUnit\Framework\TestCase;

class IdempotencyKeyManagerTest extends TestCase
{
    private ConnectionInterface $connection;
    private LoggerInterface $logger;
    private IdempotencyKeyManager $manager;

    protected function setUp(): void
    {
        $this->connection = $this->createStub(ConnectionInterface::class);
        $this->logger = $this->createStub(LoggerInterface::class);
        $this->manager = new IdempotencyKeyManager($this->connection, $this->logger);
    }

    public function testGenerateKeyReturnsUuid(): void
    {
        $key = $this->manager->generateKey();

        $this->assertIsString($key);
        $this->assertNotEmpty($key);
        // UUID v4 format: 8-4-4-4-12
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $key);
    }

    public function testGenerateKeyReturnsUniqueKeys(): void
    {
        $keys = [];
        for ($i = 0; $i < 10; $i++) {
            $keys[] = $this->manager->generateKey();
        }

        $this->assertCount(10, \array_unique($keys));
    }

    public function testGetCreateTableSQLReturnsValidSql(): void
    {
        $sql = IdempotencyKeyManager::getCreateTableSQL();

        $this->assertIsString($sql);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('stripe_idempotency_keys', $sql);
        $this->assertStringContainsString('key_value', $sql);
        $this->assertStringContainsString('expires_at', $sql);
    }

    public function testImplementsIdempotencyKeyInterface(): void
    {
        $this->assertInstanceOf(
            \MonkeysLegion\Stripe\Interface\IdempotencyKeyInterface::class,
            $this->manager,
        );
    }
}
