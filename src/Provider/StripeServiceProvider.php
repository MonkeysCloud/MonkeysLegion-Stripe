<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Provider;

use MonkeysLegion\Contracts\AbstractServiceProvider;
use MonkeysLegion\Core\Attribute\Provider;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Stripe\Client\{CheckoutSession, Product, SetupIntentService, StripeGateway, Subscription};
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

#[Provider]
final class StripeServiceProvider extends AbstractServiceProvider
{
    public function __construct(private readonly ?string $root = null) {}

    public function getDefinitions(): array
    {
        $root = $this->root;
        $definitions = [
            'stripe.config' => static function () use ($root): array {
                $defaults = require __DIR__ . '/../../config/stripe.php';
                $path = $root === null ? base_path('config/stripe.php') : $root . '/config/stripe.php';
                $config = is_file($path) ? require $path : [];

                return array_replace_recursive($defaults, is_array($config) ? $config : []);
            },
            StripeClient::class => static fn (ContainerInterface $c): StripeClient => self::client($c, 'secret_key'),
            'stripe_client_test' => static fn (ContainerInterface $c): StripeClient => self::client($c, 'test_key'),
            MemoryIdempotencyStore::class => static function (ContainerInterface $c): MemoryIdempotencyStore {
                $production = in_array($_ENV['APP_ENV'] ?? 'dev', ['prod', 'production'], true);

                return new MemoryIdempotencyStore(
                    $production ? $c->get(ConnectionManagerInterface::class) : null,
                    self::logger($c),
                );
            },
            WebhookMiddleware::class => static function (ContainerInterface $c): WebhookMiddleware {
                $config = $c->get('stripe.config');

                return new WebhookMiddleware(
                    [
                        'webhook_secret' => $config['webhook_secret'],
                        'webhook_secret_test' => $config['webhook_secret_test'],
                    ],
                    (int) $config['webhook_tolerance'],
                    $c->get(MemoryIdempotencyStore::class),
                    (int) $config['webhook_default_ttl'],
                );
            },
            WebhookController::class => static fn (ContainerInterface $c): WebhookController => new WebhookController(
                $c->get(WebhookMiddleware::class),
                $c->get(MemoryIdempotencyStore::class),
                $c->get('stripe.config'),
                self::logger($c),
            ),
        ];

        foreach ([StripeGateway::class, SetupIntentService::class, CheckoutSession::class, Subscription::class, Product::class] as $service) {
            $definitions[$service] = static fn (ContainerInterface $c) => new $service(
                [0 => $c->get(StripeClient::class), 1 => $c->get('stripe_client_test')],
                true,
                self::logger($c),
            );
        }

        return $definitions;
    }

    private static function client(ContainerInterface $container, string $key): StripeClient
    {
        $apiKey = $container->get('stripe.config')[$key] ?? null;

        return new StripeClient(['api_key' => is_string($apiKey) && $apiKey !== '' ? $apiKey : null]);
    }

    private static function logger(ContainerInterface $container): ?LoggerInterface
    {
        return $container->has(LoggerInterface::class) ? $container->get(LoggerInterface::class) : null;
    }
}
