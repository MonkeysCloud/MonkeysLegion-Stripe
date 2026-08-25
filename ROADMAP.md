# Roadmap

## Completed (v2)

### Core Payment APIs
- ✅ **Payment Intents** — Create, retrieve, confirm, cancel, capture, refund, list, update, search
- ✅ **Checkout Sessions** — Create, retrieve, list, expire, get URL, validate
- ✅ **Subscriptions** — Create, retrieve, update, cancel, list, resume, search
- ✅ **Products** — Create, retrieve, update, delete, list, search
- ✅ **Setup Intents** — Create, retrieve, confirm, cancel, list, update, validate
- ✅ **Customers** — Create, retrieve, update, delete, list, search, list payment methods
- ✅ **Bank Accounts** — Create, retrieve, update, delete, list, verify (via Customer sources)
- ✅ **Invoices** — Create, retrieve, update, delete, list, search, finalize, pay, void, send, mark uncollectible, preview
- ✅ **Payment Methods** — Create, retrieve, update, list, attach, detach

### Discount & Payouts
- ✅ **Coupons** — Create, retrieve, update, delete, list
- ✅ **Promotion Codes** — Create, retrieve, update, list (requires coupon)
- ✅ **Payouts** — Create, retrieve, update, list, cancel, reverse

### Connect
- ✅ **Connect Accounts** — Create, retrieve, update, delete, list, reject, login link
- ✅ **Connect Account Links** — Create onboarding links
- ✅ **Connect Transfers** — Create, retrieve, update, list
- ✅ **Connect Application Fees** — Retrieve, list

### Webhooks & Events
- ✅ **Webhook Processing** — Signature verification, idempotency, retry logic
- ✅ **Webhook Events** — Event types enum (90+ types), typed handler interface, dispatcher

### Infrastructure
- ✅ **DI Integration** — Service provider with `getDefinitions()` pattern
- ✅ **MLC Configuration** — Environment variable support via MLC format
- ✅ **Database Storage** — Idempotency store with MySQL, SQLite, InMemory backends
- ✅ **Idempotency Keys** — Generate, track, and clean up idempotency keys with TTL (database-backed)
- ✅ **Rate Limiting** — StripeRateLimiter middleware using MonkeysLegion Rate Limit (token bucket & sliding window)

### Observability
- ✅ **Logging** — StripeLogger with structured logging for API calls, webhooks, and idempotency events
- ✅ **Metrics** — StripeMetrics tracking call counts, latency, success/error rates with DB persistence

### CLI & Events
- ✅ **CLI Commands** — stripe:metrics, stripe:metrics:flush, stripe:webhook:send-test, stripe:idempotency:cleanup, stripe:event-types
- ✅ **Event Dispatcher** — StripeEvent, ApiErrorEvent, PaymentCreated/Succeeded/Failed, SubscriptionCreated/Cancelled, WebhookReceived events

### Currency
- ✅ **Multi-Currency** — Currency enum (100+ currencies), Money value object, CurrencyConverter with live rates

## Planned
- **Webhooks Dashboard** — Admin UI for webhook event history and retry management
