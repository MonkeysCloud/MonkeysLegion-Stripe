<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Enum;

/**
 * Common Stripe webhook event types.
 *
 * @see https://stripe.com/docs/api/events/types
 */
enum WebhookEventTypes: string
{
    // ── Charges ──────────────────────────────────────────────────
    case CHARGE_SUCCEEDED = 'charge.succeeded';
    case CHARGE_FAILED = 'charge.failed';
    case CHARGE_REFUNDED = 'charge.refunded';
    case CHARGE_CAPTURED = 'charge.captured';
    case CHARGE_EXPIRED = 'charge.expired';
    case CHARGE_PENDING = 'charge.pending';
    case CHARGE_UPDATED = 'charge.updated';

    // ── Checkout Sessions ───────────────────────────────────────
    case CHECKOUT_SESSION_COMPLETED = 'checkout.session.completed';
    case CHECKOUT_SESSION_ASYNC_PAYMENT_SUCCEEDED = 'checkout.session.async_payment_succeeded';
    case CHECKOUT_SESSION_ASYNC_PAYMENT_FAILED = 'checkout.session.async_payment_failed';
    case CHECKOUT_SESSION_EXPIRED = 'checkout.session.expired';

    // ── Customers ───────────────────────────────────────────────
    case CUSTOMER_CREATED = 'customer.created';
    case CUSTOMER_UPDATED = 'customer.updated';
    case CUSTOMER_DELETED = 'customer.deleted';
    case CUSTOMER_DISCOUNT_CREATED = 'customer.discount.created';
    case CUSTOMER_DISCOUNT_DELETED = 'customer.discount.deleted';
    case CUSTOMER_DISCOUNT_UPDATED = 'customer.discount.updated';
    case CUSTOMER_SOURCE_CREATED = 'customer.source.created';
    case CUSTOMER_SOURCE_DELETED = 'customer.source.deleted';
    case CUSTOMER_SOURCE_UPDATED = 'customer.source.updated';
    case CUSTOMER_SUBSCRIPTION_CREATED = 'customer.subscription.created';
    case CUSTOMER_SUBSCRIPTION_DELETED = 'customer.subscription.deleted';
    case CUSTOMER_SUBSCRIPTION_UPDATED = 'customer.subscription.updated';
    case CUSTOMER_SUBSCRIPTION_TRIAL_ENDING = 'customer.subscription.trial_will_end';

    // ── Invoices ────────────────────────────────────────────────
    case INVOICE_CREATED = 'invoice.created';
    case INVOICE_DELETED = 'invoice.deleted';
    case INVOICE_FINALIZED = 'invoice.finalized';
    case INVOICE_PAID = 'invoice.paid';
    case INVOICE_PAYMENT_ACTION_REQUIRED = 'invoice.payment_action_required';
    case INVOICE_PAYMENT_FAILED = 'invoice.payment_failed';
    case INVOICE_SENT = 'invoice.sent';
    case INVOICE_UPCOMING = 'invoice.upcoming';
    case INVOICE_UPDATED = 'invoice.updated';
    case INVOICE_VOIDED = 'invoice.voided';

    // ── Payment Intents ─────────────────────────────────────────
    case PAYMENT_INTENT_AMOUNT_CAPTABLEABLE_UPDATED = 'payment_intent.amount_capturable_updated';
    case PAYMENT_INTENT_CANCELED = 'payment_intent.canceled';
    case PAYMENT_INTENT_CREATED = 'payment_intent.created';
    case PAYMENT_INTENT_PARTIALLY_FUNDED = 'payment_intent.partially_funded';
    case PAYMENT_INTENT_PAYMENT_FAILED = 'payment_intent.payment_failed';
    case PAYMENT_INTENT_PROCESSING = 'payment_intent.processing';
    case PAYMENT_INTENT_REQUIRES_ACTION = 'payment_intent.requires_action';
    case PAYMENT_INTENT_SUCCEEDED = 'payment_intent.succeeded';
    case PAYMENT_INTENT_UPDATED = 'payment_intent.updated';

    // ── Setup Intents ───────────────────────────────────────────
    case SETUP_INTENT_CANCELED = 'setup_intent.canceled';
    case SETUP_INTENT_CREATED = 'setup_intent.created';
    case SETUP_INTENT_REQUIRES_ACTION = 'setup_intent.requires_action';
    case SETUP_INTENT_SETUP_FAILED = 'setup_intent.setup_failed';
    case SETUP_INTENT_SUCCEEDED = 'setup_intent.succeeded';
    case SETUP_INTENT_UPDATED = 'setup_intent.updated';

    // ── Payment Methods ─────────────────────────────────────────
    case PAYMENT_METHOD_ATTACHED = 'payment_method.attached';
    case PAYMENT_METHOD_CARD_updated = 'payment_method.card_updated';
    case PAYMENT_METHOD_DETACHED = 'payment_method.detached';
    case PAYMENT_METHOD_UPDATED = 'payment_method.updated';

    // ── Payouts ─────────────────────────────────────────────────
    case PAYOUT_CANCELED = 'payout.canceled';
    case PAYOUT_CREATED = 'payout.created';
    case PAYOUT_FAILED = 'payout.failed';
    case PAYOUT_PAID = 'payout.paid';
    case PAYOUT_UPDATED = 'payout.updated';

    // ── Subscriptions ───────────────────────────────────────────
    case SUBSCRIPTION_SCHEDULE_CANCELED = 'subscription_schedule.canceled';
    case SUBSCRIPTION_SCHEDULE_COMPLETED = 'subscription_schedule.completed';
    case SUBSCRIPTION_SCHEDULE_CREATED = 'subscription_schedule.created';
    case SUBSCRIPTION_SCHEDULE_RELEASING = 'subscription_schedule.releasing';
    case SUBSCRIPTION_SCHEDULE_UPDATED = 'subscription_schedule.updated';

    // ── Products ────────────────────────────────────────────────
    case PRODUCT_CREATED = 'product.created';
    case PRODUCT_DELETED = 'product.deleted';
    case PRODUCT_UPDATED = 'product.updated';

    // ── Coupons ─────────────────────────────────────────────────
    case COUPON_CREATED = 'coupon.created';
    case COUPON_DELETED = 'coupon.deleted';
    case COUPON_UPDATED = 'coupon.updated';

    // ── Promotion Codes ─────────────────────────────────────────
    case PROMOTION_CODE_CREATED = 'promotion_code.created';
    case PROMOTION_CODE_UPDATED = 'promotion_code.updated';

    // ── Connect ─────────────────────────────────────────────────
    case ACCOUNT_APPLICATION_AUTHORIZED = 'account.application.authorized';
    case ACCOUNT_APPLICATION_DEAUTHORIZED = 'account.application.deauthorized';
    case ACCOUNT_EXTERNAL_ACCOUNT_CREATED = 'account.external_account.created';
    case ACCOUNT_EXTERNAL_ACCOUNT_DELETED = 'account.external_account.deleted';
    case ACCOUNT_EXTERNAL_ACCOUNT_UPDATED = 'account.external_account.updated';
    case ACCOUNT_UPDATED = 'account.updated';
    case APPLICATION_FEE_CREATED = 'application_fee.created';
    case APPLICATION_FEE_REFUNDED = 'application_fee.refunded';
    case CAPABILITY_UPDATED = 'capability.updated';
    case TRANSFER_CREATED = 'transfer.created';
    case TRANSFER_FAILED = 'transfer.failed';
    case TRANSFER_PAID = 'transfer.paid';
    case TRANSFER_REVERSED = 'transfer.reversed';
    case TRANSFER_UPDATED = 'transfer.updated';

    // ── Balance ─────────────────────────────────────────────────
    case BALANCE_AVAILABLE = 'balance.available';

    // ── Disputes ────────────────────────────────────────────────
    case CHARGE_DISPUTE_CREATED = 'charge.dispute.created';
    case CHARGE_DISPUTE_UPDATED = 'charge.dispute.updated';
    case CHARGE_DISPUTE_CLOSED = 'charge.dispute.closed';
    case CHARGE_DISPUTE_FUNDS_REINSTATED = 'charge.dispute.funds_reinstated';
    case CHARGE_DISPUTE_FUNDS_WITHDRAWN = 'charge.dispute.funds_withdrawn';

    // ── Refunds ─────────────────────────────────────────────────
    case CHARGE_REFUND_CREATED = 'charge.refund.created';
    case CHARGE_REFUND_UPDATED = 'charge.refund.updated';
}
