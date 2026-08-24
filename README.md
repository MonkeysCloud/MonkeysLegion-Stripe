# MonkeysLegion Stripe

**First-class Stripe integration for the MonkeysLegion framework** — payments, subscriptions, webhooks, and checkout sessions.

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
- **🪝 Webhooks** — Signature verification, idempotency, retry logic with backoff
- **📦 DI Integration** — Automatic service registration via `getDefinitions()` pattern
- **⚙️ MLC Configuration** — Environment variable support via MLC format
- **🗄️ Storage** — MySQL, SQLite, and InMemory idempotency stores

---

## 📦 Installation

```bash
composer require monkeyscloud/monkeyslegion-stripe
```

### Register the Provider

Add the provider to your application:

```php
use MonkeysLegion\Stripe\Provider\StripeServiceProvider;

$application = Application::create(basePath: __DIR__)
    ->withProviders([
        StripeServiceProvider::class,
    ])
    ->run();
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
$subscription = $subscription->createSubscription(
    customerId: 'cus_xxx',
    priceId: 'price_xxx',
    options: ['trial_period_days' => 7]
);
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

### SetupIntentService

```php
$si = $setupIntent->createSetupIntent(['customer' => 'cus_xxx']);
$si = $setupIntent->retrieveSetupIntent('si_xxx');
$si = $setupIntent->confirmSetupIntent('si_xxx', ['payment_method' => 'pm_xxx']);
$si = $setupIntent->cancelSetupIntent('si_xxx');
$valid = $setupIntent->isValidSetupIntent('si_xxx');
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

## 🧪 Testing

```bash
# Run unit tests
composer test

# Run integration tests (requires Stripe CLI)
STRIPE_SECRET_KEY=sk_test_xxx composer test:integration

# Run with Docker
STRIPE_SECRET_KEY=sk_test_xxx composer test:integration:docker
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
- `monkeyscloud/monkeyslegion-core` ^2.0
- `monkeyscloud/monkeyslegion-database` ^2.0
- `monkeyscloud/monkeyslegion-di` ^2.0
- `monkeyscloud/monkeyslegion-http` ^2.0
- `monkeyscloud/monkeyslegion-logger` ^2.0
- `monkeyscloud/monkeyslegion-mlc` ^3.0

---

## 📜 License

MIT — see [LICENSE](LICENSE).
