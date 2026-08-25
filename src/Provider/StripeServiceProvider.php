<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Provider;

use MonkeysLegion\Contracts\AbstractServiceProvider;
use MonkeysLegion\Core\Attribute\Provider;
use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\DI\Contracts\ContainerInterface;
use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Mlc\Config as MlcConfig;
use MonkeysLegion\Stripe\Client\{
    BankAccount,
    CheckoutSession,
    ConnectAccount,
    ConnectAccountLink,
    ConnectApplicationFee,
    ConnectTransfer,
    Coupon,
    Customer,
    Invoice,
    PaymentMethod,
    Payout,
    Product,
    PromotionCode,
    SetupIntentService,
    StripeGateway,
    Subscription
};
use MonkeysLegion\Stripe\Currency\CurrencyConverter;
use MonkeysLegion\Stripe\Enum\Stages;
use MonkeysLegion\Stripe\Interface\{
    BankAccountInterface,
    CheckoutSessionInterface,
    ConnectAccountInterface,
    ConnectAccountLinkInterface,
    ConnectApplicationFeeInterface,
    ConnectTransferInterface,
    CouponInterface,
    CustomerInterface,
    InvoiceInterface,
    PaymentMethodInterface,
    PayoutInterface,
    ProdcutInterface,
    PromotionCodeInterface,
    SetupIntentServiceInterface,
    StripeGatewayInterface,
    SubscriptionInterface
};
use MonkeysLegion\Stripe\Interface\IdempotencyKeyInterface;
use MonkeysLegion\Stripe\Logging\StripeLogger;
use MonkeysLegion\Stripe\Logging\StripeMetrics;
use MonkeysLegion\Stripe\Middleware\StripeRateLimiter;
use MonkeysLegion\Stripe\Middleware\WebhookMiddleware;
use MonkeysLegion\Stripe\Storage\IdempotencyKeyManager;
use MonkeysLegion\Stripe\Storage\MemoryIdempotencyStore;
use MonkeysLegion\Stripe\Webhook\WebhookController;
use MonkeysLegion\Stripe\Webhook\WebhookEventDispatcher;
use Psr\EventDispatcher\EventDispatcherInterface;
use Stripe\StripeClient as StripePhpClient;

/**
 * MonkeysLegion Stripe — Service Provider
 *
 * Registers all Stripe services with the DI container using the
 * standard MonkeysLegion provider pattern (getDefinitions()).
 *
 * Configuration is read from the 'stripe.*' section of the MLC config.
 * Database services should be registered by the DatabaseProvider.
 */
#[Provider(priority: 0, context: 'all')]
final class StripeServiceProvider extends AbstractServiceProvider
{
    /**
     * {@inheritdoc}
     */
    public function getDefinitions(): array
    {
        return [
            // ── Stripe PHP Client (Test Mode) ─────────────────────
            'stripe.client.test' => static function (ContainerInterface $c): StripePhpClient {
                $mlc = self::getMlcConfig($c);
                $testKey = $mlc->getString('stripe.test_key', '');

                return new StripePhpClient($testKey);
            },

            // ── Stripe PHP Client (Live Mode) ─────────────────────
            'stripe.client.live' => static function (ContainerInterface $c): StripePhpClient {
                $mlc = self::getMlcConfig($c);
                $secretKey = $mlc->getString('stripe.secret_key', '');

                return new StripePhpClient($secretKey);
            },

            // ── Idempotency Store ─────────────────────────────────
            MemoryIdempotencyStore::class => static function (ContainerInterface $c): MemoryIdempotencyStore {
                $conn = self::getConnection($c);
                $logger = self::getLogger($c);

                return new MemoryIdempotencyStore($conn, $logger);
            },

            // ── Webhook Middleware ─────────────────────────────────
            WebhookMiddleware::class => static function (ContainerInterface $c): WebhookMiddleware {
                $mlc = self::getMlcConfig($c);
                $store = $c->get(MemoryIdempotencyStore::class);

                $keys = [
                    'webhook_secret' => $mlc->getString('stripe.webhook_secret', ''),
                    'webhook_secret_test' => $mlc->getString('stripe.webhook_secret_test', ''),
                ];

                $tolerance = $mlc->getInt('stripe.webhook_tolerance', 300);
                $ttl = $mlc->getInt('stripe.webhook_default_ttl', 172800);
                $stage = self::getStage($mlc);

                return new WebhookMiddleware(
                    $keys,
                    $tolerance,
                    $store,
                    $ttl,
                    $stage,
                );
            },

            // ── Webhook Controller ─────────────────────────────────
            WebhookController::class => static function (ContainerInterface $c): WebhookController {
                $middleware = $c->get(WebhookMiddleware::class);
                $store = $c->get(MemoryIdempotencyStore::class);
                $logger = self::getLogger($c);

                return new WebhookController($middleware, $store, $c, $logger);
            },

            // ── Stripe Gateway ────────────────────────────────────
            StripeGateway::class => static function (ContainerInterface $c): StripeGateway {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new StripeGateway($clients, true, $logger, null, $dispatcher);
            },

            // ── Setup Intent Service ──────────────────────────────
            SetupIntentService::class => static function (ContainerInterface $c): SetupIntentService {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new SetupIntentService($clients, true, $logger, null, $dispatcher);
            },

            // ── Checkout Session ──────────────────────────────────
            CheckoutSession::class => static function (ContainerInterface $c): CheckoutSession {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new CheckoutSession($clients, true, $logger, null, $dispatcher);
            },

            // ── Subscription ──────────────────────────────────────
            Subscription::class => static function (ContainerInterface $c): Subscription {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Subscription($clients, true, $logger, null, $dispatcher);
            },

            // ── Product ───────────────────────────────────────────
            Product::class => static function (ContainerInterface $c): Product {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Product($clients, true, $logger, null, $dispatcher);
            },

            // ── Customer ──────────────────────────────────────────
            Customer::class => static function (ContainerInterface $c): Customer {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Customer($clients, true, $logger, null, $dispatcher);
            },

            // ── Bank Account ───────────────────────────────────────
            BankAccount::class => static function (ContainerInterface $c): BankAccount {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new BankAccount($clients, true, $logger, null, $dispatcher);
            },

            // ── Invoice ────────────────────────────────────────────
            Invoice::class => static function (ContainerInterface $c): Invoice {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Invoice($clients, true, $logger, null, $dispatcher);
            },

            // ── Payment Method ─────────────────────────────────────
            PaymentMethod::class => static function (ContainerInterface $c): PaymentMethod {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new PaymentMethod($clients, true, $logger, null, $dispatcher);
            },

            // ── Coupon ──────────────────────────────────────────────
            Coupon::class => static function (ContainerInterface $c): Coupon {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Coupon($clients, true, $logger, null, $dispatcher);
            },

            // ── Promotion Code ──────────────────────────────────────
            PromotionCode::class => static function (ContainerInterface $c): PromotionCode {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new PromotionCode($clients, true, $logger, null, $dispatcher);
            },

            // ── Payout ─────────────────────────────────────────────
            Payout::class => static function (ContainerInterface $c): Payout {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new Payout($clients, true, $logger, null, $dispatcher);
            },

            // ── Connect: Account ───────────────────────────────────
            ConnectAccount::class => static function (ContainerInterface $c): ConnectAccount {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new ConnectAccount($clients, true, $logger, null, $dispatcher);
            },

            // ── Connect: Account Link ──────────────────────────────
            ConnectAccountLink::class => static function (ContainerInterface $c): ConnectAccountLink {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new ConnectAccountLink($clients, true, $logger, null, $dispatcher);
            },

            // ── Connect: Transfer ──────────────────────────────────
            ConnectTransfer::class => static function (ContainerInterface $c): ConnectTransfer {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new ConnectTransfer($clients, true, $logger, null, $dispatcher);
            },

            // ── Connect: Application Fee ───────────────────────────
            ConnectApplicationFee::class => static function (ContainerInterface $c): ConnectApplicationFee {
                $clients = self::getStripeClients($c);
                $logger = self::getLogger($c);
                $dispatcher = self::getEventDispatcher($c);

                return new ConnectApplicationFee($clients, true, $logger, null, $dispatcher);
            },

            // ── Webhook Event Dispatcher ────────────────────────────
            WebhookEventDispatcher::class => static function (ContainerInterface $c): WebhookEventDispatcher {
                $logger = self::getLogger($c);

                return new WebhookEventDispatcher($logger);
            },

            // ── Idempotency Key Manager ──────────────────────────
            IdempotencyKeyManager::class => static function (ContainerInterface $c): IdempotencyKeyManager {
                $conn = self::getConnection($c);
                $logger = self::getLogger($c);

                return new IdempotencyKeyManager($conn, $logger);
            },

            IdempotencyKeyInterface::class => IdempotencyKeyManager::class,

            // ── Stripe Rate Limiter ──────────────────────────────
            StripeRateLimiter::class => static function (ContainerInterface $c): StripeRateLimiter {
                $logger = self::getLogger($c);

                return new StripeRateLimiter($logger);
            },

            // ── Stripe Logger ──────────────────────────────────
            StripeLogger::class => static function (ContainerInterface $c): StripeLogger {
                $logger = self::getLogger($c);

                return new StripeLogger($logger);
            },

            // ── Stripe Metrics ──────────────────────────────────
            StripeMetrics::class => static function (ContainerInterface $c): StripeMetrics {
                $conn = self::getConnection($c);
                $logger = self::getLogger($c);

                return new StripeMetrics($conn, $logger);
            },

            // ── Currency Converter ────────────────────────────
            CurrencyConverter::class => static function (ContainerInterface $c): CurrencyConverter {
                $logger = self::getLogger($c);

                return new CurrencyConverter($logger);
            },

            // ── Interface Bindings ─────────────────────────────────
            StripeGatewayInterface::class => StripeGateway::class,
            CheckoutSessionInterface::class => CheckoutSession::class,
            SubscriptionInterface::class => Subscription::class,
            SetupIntentServiceInterface::class => SetupIntentService::class,
            ProdcutInterface::class => Product::class,
            CustomerInterface::class => Customer::class,
            BankAccountInterface::class => BankAccount::class,
            InvoiceInterface::class => Invoice::class,
            PaymentMethodInterface::class => PaymentMethod::class,
            CouponInterface::class => Coupon::class,
            PromotionCodeInterface::class => PromotionCode::class,
            PayoutInterface::class => Payout::class,
            ConnectAccountInterface::class => ConnectAccount::class,
            ConnectAccountLinkInterface::class => ConnectAccountLink::class,
            ConnectTransferInterface::class => ConnectTransfer::class,
            ConnectApplicationFeeInterface::class => ConnectApplicationFee::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function context(): string
    {
        return 'all';
    }

    /**
     * {@inheritdoc}
     */
    public function provides(): array
    {
        return [
            'stripe.client.test',
            'stripe.client.live',
            MemoryIdempotencyStore::class,
            WebhookMiddleware::class,
            WebhookController::class,
            StripeGateway::class,
            SetupIntentService::class,
            CheckoutSession::class,
            Subscription::class,
            Product::class,
            Customer::class,
            BankAccount::class,
            Invoice::class,
            PaymentMethod::class,
            Coupon::class,
            PromotionCode::class,
            Payout::class,
            ConnectAccount::class,
            ConnectAccountLink::class,
            ConnectTransfer::class,
            ConnectApplicationFee::class,
            WebhookEventDispatcher::class,
            StripeGatewayInterface::class,
            CheckoutSessionInterface::class,
            SubscriptionInterface::class,
            SetupIntentServiceInterface::class,
            ProdcutInterface::class,
            CustomerInterface::class,
            BankAccountInterface::class,
            InvoiceInterface::class,
            PaymentMethodInterface::class,
            CouponInterface::class,
            PromotionCodeInterface::class,
            PayoutInterface::class,
            ConnectAccountInterface::class,
            ConnectAccountLinkInterface::class,
            ConnectTransferInterface::class,
            ConnectApplicationFeeInterface::class,
            IdempotencyKeyManager::class,
            IdempotencyKeyInterface::class,
            StripeRateLimiter::class,
            StripeLogger::class,
            StripeMetrics::class,
            CurrencyConverter::class,
        ];
    }

    // ── Private Helpers ────────────────────────────────────────────

    /**
     * Get MLC config from container.
     */
    private static function getMlcConfig(ContainerInterface $c): MlcConfig
    {
        return $c->get(MlcConfig::class);
    }

    /**
     * Get logger from container, fallback to NullHandler-based Logger.
     */
    private static function getLogger(ContainerInterface $c): LoggerInterface
    {
        try {
            $logger = $c->get(LoggerInterface::class);
            if ($logger instanceof LoggerInterface) {
                return $logger;
            }
        } catch (\Throwable) {
            // Logger not registered
        }

        return new Logger(handlers: [new NullHandler()]);
    }

    /**
     * Get database connection from container.
     */
    private static function getConnection(ContainerInterface $c): ConnectionInterface
    {
        return $c->get(ConnectionInterface::class);
    }

    /**
     * Get both test and live Stripe PHP clients.
     *
     * @return array{0: StripePhpClient, 1: StripePhpClient}
     */
    private static function getStripeClients(ContainerInterface $c): array
    {
        return [
            $c->get('stripe.client.test'),
            $c->get('stripe.client.live'),
        ];
    }

    /**
     * Get event dispatcher from container.
     *
     * Throws \RuntimeException if the EventDispatcher is not registered.
     * The main application must register the EventProvider (monkeyslegion-events).
     */
    private static function getEventDispatcher(ContainerInterface $c): EventDispatcherInterface
    {
        if (!$c->has(EventDispatcherInterface::class)) {
            throw new \RuntimeException(
                'EventDispatcherInterface is not registered in the container. '
                . 'Please register the MonkeysLegion Events provider (EventProvider) in your application. '
                . 'Install: composer require monkeyscloud/monkeyslegion-events',
            );
        }

        return $c->get(EventDispatcherInterface::class);
    }

    /**
     * Determine the current stage from MLC config.
     */
    private static function getStage(MlcConfig $mlc): Stages
    {
        $mode = $mlc->getString('stripe.mode', 'test');
        return Stages::tryFrom($mode) ?? Stages::DEV;
    }
}
