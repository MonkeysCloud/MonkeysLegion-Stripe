<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Integration\Storage;

use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\DI\ContainerBuilder;
use MonkeysLegion\Stripe\Provider\StripeServiceProvider;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Storage\Stores\MySQLStore;
use PHPUnit\Framework\TestCase;

final class MySQLStoreTest extends TestCase
{
    public function testProductionProviderUsesTheHostManagerAndPersistsEvents(): void
    {
        $database = getenv('STRIPE_TEST_MYSQL_DATABASE');
        if ($database === false || $database === '') {
            self::markTestSkipped('Set STRIPE_TEST_MYSQL_DATABASE to a disposable MySQL database.');
        }

        $manager = ConnectionManager::fromArray([
            'mysql' => [
                'driver' => 'mysql',
                'host' => getenv('STRIPE_TEST_MYSQL_HOST') ?: '127.0.0.1',
                'port' => (int) (getenv('STRIPE_TEST_MYSQL_PORT') ?: 3306),
                'database' => $database,
                'username' => getenv('STRIPE_TEST_MYSQL_USER') ?: 'root',
                'password' => getenv('STRIPE_TEST_MYSQL_PASSWORD') ?: '',
            ],
        ]);
        $previousEnv = $_ENV['APP_ENV'];
        $_ENV['APP_ENV'] = 'production';
        try {
            $container = (new ContainerBuilder())->addDefinitions([
                ConnectionManagerInterface::class => $manager,
            ])->addDefinitions((new StripeServiceProvider())->getDefinitions())->build();
            $store = $container->get(MemoryIdempotencyStore::class);
            self::assertInstanceOf(MySQLStore::class, $store->getStore());

            $store->markAsProcessed('evt_active', 300, ['example' => 'active']);
            $store->markAsProcessed('evt_expired', -60, ['example' => 'expired']);
            $store->markAsProcessed('evt_forever', null, ['example' => 'forever']);
            self::assertTrue($store->isProcessed('evt_active'));
            self::assertFalse($store->isProcessed('evt_missing'));
            self::assertFalse($store->isProcessed('evt_expired'));
            $store->cleanupExpired();
            self::assertEqualsCanonicalizing([['example' => 'active'], ['example' => 'forever']], $store->getAllEvents());
            $store->removeEvent('evt_active');
            self::assertFalse($store->isProcessed('evt_active'));
            self::assertSame([['example' => 'forever']], $store->getAllEvents());
            $store->clearAll();
            self::assertSame([], $store->getAllEvents());
        } finally {
            $_ENV['APP_ENV'] = $previousEnv;
            $manager->write()->execute('DROP TABLE IF EXISTS idempotency_store');
            $manager->disconnectAll();
        }
    }
}
