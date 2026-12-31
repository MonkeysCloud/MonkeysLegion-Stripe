<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Integration\Provider;

use MonkeysLegion\Contracts\ServiceProviderInterface;
use MonkeysLegion\Core\Attribute\Provider;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\DI\ContainerBuilder;
use MonkeysLegion\Stripe\Client\StripeGateway;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Provider\StripeServiceProvider;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Storage\Stores\SQLiteStore;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use PHPUnit\Framework\TestCase;
use Stripe\StripeClient;

final class StripeServiceProviderTest extends TestCase
{
    public function testDefinitionsUseHostConfigAndShareServicesWithoutOpeningTheHostDatabase(): void
    {
        $provider = new StripeServiceProvider(__DIR__ . '/fixtures');
        self::assertInstanceOf(ServiceProviderInterface::class, $provider);
        self::assertCount(1, (new \ReflectionClass($provider))->getAttributes(Provider::class));

        $container = (new ContainerBuilder())->addDefinitions([
            ConnectionManagerInterface::class => static fn () => throw new \LogicException('Unexpected database access'),
        ])->addDefinitions($provider->getDefinitions())->build();

        $gateway = $container->get(StripeGateway::class);
        $testClient = $container->get('stripe_client_test');
        $liveClient = $container->get(StripeClient::class);
        self::assertSame('sk_test_fixture', $testClient->getApiKey());
        self::assertSame('sk_live_fixture', $liveClient->getApiKey());
        self::assertSame($testClient, $gateway->getStripeClient());
        $gateway->setTestMode(false);
        self::assertSame($liveClient, $gateway->getStripeClient());

        $store = $container->get(MemoryIdempotencyStore::class);
        self::assertInstanceOf(SQLiteStore::class, $store->getStore());
        $middleware = $container->get(WebhookMiddleware::class);
        self::assertSame('whsec_test_fixture', $middleware->getEndPointSecret());
        self::assertSame($store, $middleware->getIdempotencyStore());
        self::assertSame($store, $container->get(WebhookController::class)->getIdempotencyStore());
    }
}
