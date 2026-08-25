# MonkeysLegion Stripe

**First-class Stripe integration for the MonkeysLegion framework** — payments, subscriptions, webhooks, checkout sessions, Connect, and more.

[![PHP Version](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![CI](https://github.com/monkeyscloud/monkeyslegion-stripe/actions/workflows/ci.yml/badge.svg)](https://github.com/monkeyscloud/monkeyslegion-stripe/actions)
[![Total Downloads](https://img.shields.io/packagist/dt/monkeyscloud/monkeyslegion-stripe)](https://packagist.org/packages/monkeyscloud/monkeyslegion-stripe)

---

## ✨ Features

- **💳 Payment Intents** — Create, retrieve, confirm, cancel, capture, refund, list, update, search
- **🛒 Checkout Sessions** — Create, retrieve, list, expire, validate, get URL
- **🔄 Subscriptions** — Create, retrieve, update, cancel, list, resume, search
- **📦 Products** — Create, retrieve, update, delete, list, search
- **🔧 Setup Intents** — Create, retrieve, confirm, cancel, list, update, validate
- **👤 Customers** — Create, retrieve, update, delete, list, search, list payment methods
- **🏦 Bank Accounts** — Create, retrieve, update, delete, list, verify
- **🧾 Invoices** — Create, retrieve, update, delete, list, search, finalize, pay, void, send, mark uncollectible, preview
- **💳 Payment Methods** — Create, retrieve, update, list, attach, detach
- **🏷️ Coupons & Promotion Codes** — CRUD operations for discounts
- **💸 Payouts** — Create, retrieve, update, list, cancel, reverse
- **🔗 Connect** — Accounts, Account Links, Transfers, Application Fees
- **🪝 Webhooks** — Signature verification, idempotency, retry logic, typed event dispatcher
- **🔑 Idempotency Keys** — Generate, track, and clean up idempotency keys with TTL
- **🚦 Rate Limiting** — Token bucket & sliding window via MonkeysLegion Rate Limit
- **📊 Logging & Metrics** — Structured logging and API call metrics with DB persistence
- **🌍 Multi-Currency** — Currency enum (100+ currencies), Money value object, CurrencyConverter
- **🖥️ CLI Commands** — Metrics display, webhook testing, idempotency cleanup, event types list
- **⚡ Event Dispatcher** — PSR-14 compliant events for payments, subscriptions, and errors
- **📦 DI Integration** — Automatic service registration via `getDefinitions()` pattern
- **⚙️ MLC Configuration** — Environment variable support via MLC format
- **🗄️ Storage** — MySQL, SQLite, and InMemory idempotency stores

---

## 📦 Installation

```bash
composer require monkeyscloud/monkeyslegion-stripe
```

### Register the Provider

The `StripeServiceProvider` is auto-discovered via `ProviderInterface`. If you need to register it manually:

```php
use MonkeysLegion\Stripe\Provider\StripeServiceProvider;

$application = Application::create(basePath: __DIR__)
    ->withProviders([
        StripeServiceProvider::class,
    ])
    ->run();
```

### Event Dispatcher Required

This package requires the MonkeysLegion Events package. Make sure it is registered:

```bash
composer require monkeyscloud/monkeyslegion-events
```

---

## 🚀 Quick Start

### 1. Configuration

Create `config/stripe.mlc`:

```mlc
stripe {
    secret_key = ${STRIPE_SECRET_KEY:-}
    test_key = ${STRIPE_TEST_KEY:-}
    publishable_key = ${STRIPE_PUBLISHABLE_KEY:-}

    webhook_secret = ${STRIPE_WEBHOOK_SECRET:-}
    webhook_secret_test = ${STRIPE_WEBHOOK_SECRET_TEST:-}

    api_version = ${STRIPE_API_VERSION:-2025-04-30}
    currency = ${STRIPE_CURRENCY:-usd}
    timeout = ${STRIPE_TIMEOUT:-60}
}
```

### 2. Use Services

```php
// Services are automatically registered in the DI container
$gateway = $container->get(StripeGateway::class);
$checkout = $container->get(CheckoutSession::class);
$subscription = $container->get(Subscription::class);
$product = $container->get(Product::class);
$customer = $container->get(Customer::class);
$invoice = $container->get(Invoice::class);

// Create a payment intent
$pi = $gateway->createPaymentIntent(1000, 'usd');  // $10.00

// Create a checkout session
$session = $checkout->createCheckoutSession([
    'line_items' => [
        [
            'price_data' => [
                'currency' => 'usd',
                'product_data' => ['name' => 'Premium Plan'],
                'unit_amount' => 2000,
            ],
            'quantity' => 1,
        ],
    ],
    'mode' => 'payment',
    'success_url' => 'https://example.com/success',
    'cancel_url' => 'https://example.com/cancel',
]);

// Create a subscription
$sub = $subscription->createSubscription(
    customerId: 'cus_xxx',
    priceId: 'price_xxx',
    options: ['trial_period_days' => 7]
);

// Multi-currency support
use MonkeysLegion\Stripe\Currency\Money;
use MonkeysLegion\Stripe\Currency\Currency;

$amount = Money::fromDisplay(10.00, Currency::USD);
$inEur = $converter->convertMoney($amount, Currency::EUR);
```

### 3. Webhook Handling

```php
$webhookController = $container->get(WebhookController::class);

$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

$result = $webhookController->handle($payload, $sigHeader, function ($event) {
    match ($event['type']) {
        'payment_intent.succeeded' => handlePaymentSuccess($event['data']['object']),
        'customer.subscription.created' => handleNewSubscription($event['data']['object']),
        default => null,
    };

    return ['status' => 'ok'];
});
```

### 4. Typed Event Handlers

```php
use MonkeysLegion\Stripe\Interface\WebhookEventHandlerInterface;
use Stripe\Event;

class PaymentSuccessHandler implements WebhookEventHandlerInterface
{
    public function getEventTypes(): array
    {
        return ['payment_intent.succeeded'];
    }

    public function handle(Event $event): mixed
    {
        // Process payment...
        return ['processed' => true];
    }
}

// Register with the dispatcher
$dispatcher = $container->get(WebhookEventDispatcher::class);
$dispatcher->addHandler(new PaymentSuccessHandler());
```

### 5. Idempotency Keys

```php
$keyManager = $container->get(IdempotencyKeyManager::class);

$key = $keyManager->generateKey();
if (!$keyManager->isKeyUsed($key)) {
    // Make Stripe API call with idempotency key
    $keyManager->markKeyUsed($key, ttl: 86400);
}
```

### 6. Rate Limiting

```php
$rateLimiter = $container->get(StripeRateLimiter::class);

$result = $rateLimiter->execute(
    callback: fn() => $gateway->createPaymentIntent(1000, 'usd'),
    key: 'stripe_api',
    maxAttempts: 100,
    windowSeconds: 60,
);
```

---

## 🔧 Configuration Reference

| Key | Default | Description |
|-----|---------|-------------|
| `secret_key` | — | Stripe secret API key |
| `test_key` | — | Stripe test secret key |
| `publishable_key` | — | Stripe publishable key |
| `webhook_secret` | — | Webhook signing secret (production) |
| `webhook_secret_test` | — | Webhook signing secret (test mode) |
| `api_version` | `2025-04-30` | Stripe API version |
| `currency` | `usd` | Default currency |
| `currency_limit` | `100000` | Max transaction amount in cents |
| `webhook_tolerance` | `300` | Signature verification tolerance (seconds) |
| `webhook_default_ttl` | `172800` | Idempotency store TTL (seconds) |
| `timeout` | `60` | API request timeout |
| `webhook_retries` | `3` | Max webhook retry attempts |
| `max_payload_size` | `131072` | Max webhook payload size (bytes) |

---

## 📋 API Reference

### StripeGateway

```php
// Payment Intents
$pi = $gateway->createPaymentIntent(1000, 'usd');
$pi = $gateway->retrievePaymentIntent('pi_xxx');
$pi = $gateway->confirmPaymentIntent('pi_xxx', ['payment_method' => 'pm_xxx']);
$pi = $gateway->cancelPaymentIntent('pi_xxx');
$pi = $gateway->capturePaymentIntent('pi_xxx');
$refund = $gateway->refundPaymentIntent('pi_xxx', ['amount' => 500]);
$pi = $gateway->updatePaymentIntent('pi_xxx', ['metadata' => ['key' => 'value']]);
$list = $gateway->listPaymentIntent(['limit' => 10]);
$results = $gateway->searchPaymentIntent(['query' => 'status:"succeeded"']);
$valid = $gateway->isValidPaymentIntent('pi_xxx');
```

### CheckoutSession

```php
$session = $checkout->createCheckoutSession([...]);
$session = $checkout->retrieveCheckoutSession('cs_xxx');
$url = $checkout->getCheckoutUrl([...]);
$valid = $checkout->isValidCheckoutSession('cs_xxx');
$expired = $checkout->isExpiredCheckoutSession('cs_xxx');
```

### Subscription

```php
$sub = $subscription->createSubscription('cus_xxx', 'price_xxx');
$sub = $subscription->retrieveSubscription('sub_xxx');
$sub = $subscription->updateSubscription('sub_xxx', ['metadata' => [...]]);
$sub = $subscription->cancelSubscription('sub_xxx', ['at_period_end' => true]);
$sub = $subscription->resumeSubscription('sub_xxx');
$list = $subscription->listSubscriptions('cus_xxx');
$results = $subscription->searchSubscriptions([...]);
```

### Product

```php
$product = $product->createProduct(['name' => 'Premium Plan']);
$product = $product->retrieveProduct('prod_xxx');
$product = $product->updateProduct('prod_xxx', ['name' => 'Updated']);
$product = $product->deleteProduct('prod_xxx');
$list = $product->listProducts(['active' => true]);
$results = $product->searchProducts('metadata["plan"]:"premium"');
```

### Customer

```php
$customer = $customer->createCustomer(['email' => 'user@example.com']);
$customer = $customer->retrieveCustomer('cus_xxx');
$customer = $customer->updateCustomer('cus_xxx', ['metadata' => ['key' => 'value']]);
$customer = $customer->deleteCustomer('cus_xxx');
$list = $customer->listCustomers(['limit' => 10]);
$pmList = $customer->listCustomerPaymentMethods('cus_xxx');
```

### SetupIntentService

```php
$si = $setupIntent->createSetupIntent(['customer' => 'cus_xxx']);
$si = $setupIntent->retrieveSetupIntent('si_xxx');
$si = $setupIntent->confirmSetupIntent('si_xxx', ['payment_method' => 'pm_xxx']);
$si = $setupIntent->cancelSetupIntent('si_xxx');
$valid = $setupIntent->isValidSetupIntent('si_xxx');
```

### Connect

```php
$account = $connectAccount->createAccount(['type' => 'express']);
$link = $connectAccountLink->createAccountLink([...]);
$transfer = $connectTransfer->createTransfer(['amount' => 1000, 'currency' => 'usd', 'destination' => 'acct_xxx']);
$fee = $connectAppFee->retrieveApplicationFee('fee_xxx');
```

### Multi-Currency

```php
use MonkeysLegion\Stripe\Currency\{Currency, Money, CurrencyConverter};

// Create Money objects
$usd = Money::fromDisplay(10.00, Currency::USD);
$jpy = Money::fromStripeAmount(1000, 'JPY');

// Convert between currencies
$converter = $container->get(CurrencyConverter::class);
$converter->fetchRates(); // or setRates([...])
$eur = $converter->convertMoney($usd, Currency::EUR);

// Format for display
echo $usd->format(); // "$10.00"
```

---

## 🪝 Webhook Processing

### Signature Verification

The `WebhookMiddleware` handles Stripe signature verification with configurable tolerance:

```php
$middleware = new WebhookMiddleware(
    endpointSecrets: [
        'webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET'),
        'webhook_secret_test' => getenv('STRIPE_WEBHOOK_SECRET_TEST'),
    ],
    tolerance: 300,  // 5 minutes
    idempotencyStore: $store,
    defaultTtl: 172800,  // 48 hours
);
```

### Idempotency

Events are tracked to prevent duplicate processing:

```php
// Check if event was already processed
if ($store->isProcessed('evt_xxx')) {
    throw new EventAlreadyProcessedException('evt_xxx');
}

// Mark as processed
$store->markAsProcessed('evt_xxx', $ttl);
```

### Retry Logic

The `WebhookController` implements retry logic based on environment:

| Environment | Retries | Backoff |
|-------------|---------|---------|
| `dev` | Disabled | — |
| `test`/`testing` | Enabled | Instant |
| `prod`/`production` | Enabled | Exponential (60s, 120s, ...) |

---

## 🗄️ Storage Backends

### InMemory (Development)

```php
$store = new InMemoryStore();  // No persistence, fast
```

### SQLite (Testing)

```php
$store = new SQLiteStore('idempotency_store');  // In-memory by default
$store = new SQLiteStore('idempotency_store', '/path/to/file.db');  // File-based
```

### MySQL (Production)

```php
$store = new MySQLStore($connection, 'idempotency_store', $logger);
```

---

## 🖥️ CLI Commands

```bash
# Display API metrics
php artisan stripe:metrics
php artisan stripe:metrics --resource=paymentIntents
php artisan stripe:metrics --reset

# Flush metrics to database
php artisan stripe:metrics:flush

# Send test webhook
php artisan stripe:webhook:send-test --type=payment_intent.succeeded

# Cleanup expired idempotency keys
php artisan stripe:idempotency:cleanup

# List available event types
php artisan stripe:event-types --filter=charge
```

---

## 🧪 Testing

```bash
# Run unit tests
composer test

# Run integration tests (requires Stripe CLI)
RUN_INTEGRATION_TESTS=1 STRIPE_SECRET_KEY=sk_test_xxx composer test:integration

# Run with Docker
composer test:integration:docker
```

See [TESTING.md](TESTING.md) for details.

---

## 📚 Documentation

- [CONTRIBUTING.md](CONTRIBUTING.md) — How to contribute
- [TESTING.md](TESTING.md) — Testing guide
- [SECURITY.md](SECURITY.md) — Security policy
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) — Community guidelines
- [ROADMAP.md](ROADMAP.md) — Planned features

---

## 📄 Requirements

- **PHP 8.4+**
- `stripe/stripe-php` ^17.3
- `monkeyscloud/monkeyslegion-contracts` ^2.0
- `monkeyscloud/monkeyslegion-core` ^2.0
- `monkeyscloud/monkeyslegion-database` ^2.0
- `monkeyscloud/monkeyslegion-di` ^2.0
- `monkeyscloud/monkeyslegion-events` ^2.0
- `monkeyscloud/monkeyslegion-http` ^2.0
- `monkeyscloud/monkeyslegion-logger` ^2.0
- `monkeyscloud/monkeyslegion-mlc` ^3.0
- `monkeyscloud/monkeyslegion-rate-limit` ^1.0
- `ramsey/uuid` ^4.9

---

## 📜 License

MIT — see [LICENSE](LICENSE).
