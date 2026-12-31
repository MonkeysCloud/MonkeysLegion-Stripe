<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

abstract class TestCase extends PHPUnitTestCase
{
    protected function nullLogger(): LoggerInterface
    {
        return new NullLogger();
    }

    protected function getTestWebhookPayload(): string
    {
        return json_encode([
            'id' => 'evt_' . uniqid(),
            'object' => 'event',
            'api_version' => '2025-04-30',
            'created' => time(),
            'data' => [
                'object' => [
                    'id' => 'ch_' . uniqid(),
                    'object' => 'charge',
                    'amount' => 2000,
                    'currency' => 'usd',
                ]
            ],
            'type' => 'charge.succeeded',
            'livemode' => false,
        ], JSON_THROW_ON_ERROR);
    }

    protected function getTestSignatureHeader(string $payload, string $secret): string
    {
        $timestamp = time();
        $signedPayload = "{$timestamp}.{$payload}";
        $signature = hash_hmac('sha256', $signedPayload, $secret);

        return "t={$timestamp},v1={$signature}";
    }
}
