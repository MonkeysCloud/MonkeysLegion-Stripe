<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Set testing environment variables
$_ENV['APP_ENV'] = 'testing';

// Initialize test environment
\Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY'] ?? 'sk_test_1234');
\Stripe\Stripe::setApiVersion('2025-04-30');
