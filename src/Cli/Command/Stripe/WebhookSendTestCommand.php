<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Cli\Command\Stripe;

use MonkeysLegion\Cli\Console\Attributes\Command as CommandAttr;
use MonkeysLegion\Cli\Console\Command;
use MonkeysLegion\Cli\Console\Traits\Cli;

/**
 * Send a test webhook event to the local webhook endpoint.
 *
 * Usage: stripe:webhook:send-test [--type=payment_intent.succeeded] [--url=http://localhost:8000/webhook/stripe]
 */
#[CommandAttr('stripe:webhook:send-test', 'Send a test webhook event to the local endpoint')]
final class WebhookSendTestCommand extends Command
{
    use Cli;

    public function handle(): int
    {
        $eventType = $this->option('type') ?? 'payment_intent.succeeded';
        $url = $this->option('url') ?? 'http://localhost:8000/webhook/stripe';

        $this->cliLine()
            ->info("Sending test webhook event: {$eventType}")
            ->print();

        $payload = \json_encode([
            'id' => 'evt_test_' . \bin2hex(\random_bytes(16)),
            'object' => 'event',
            'type' => $eventType,
            'livemode' => false,
            'created' => \time(),
            'api_version' => '2024-12-18.acacia',
            'data' => [
                'object' => $this->generateEventObject($eventType),
            ],
        ]);

        $startTime = \microtime(true);

        $ch = \curl_init($url);
        \curl_setopt_array($ch, [
            \CURLOPT_POST => true,
            \CURLOPT_POSTFIELDS => $payload,
            \CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Stripe-Signature: t=' . \time() . ',v1=test_signature',
            ],
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_TIMEOUT => 30,
        ]);

        $response = \curl_exec($ch);
        $httpCode = \curl_getinfo($ch, \CURLINFO_HTTP_CODE);
        $error = \curl_error($ch);
        \curl_close($ch);

        $latencyMs = \round((\microtime(true) - $startTime) * 1000, 2);

        if ($error) {
            $this->cliLine()
                ->error("cURL error: {$error}")
                ->print();
            return self::FAILURE;
        }

        $this->cliLine()
            ->add('HTTP Status: ', 'gray')
            ->add((string) $httpCode, $httpCode >= 200 && $httpCode < 300 ? 'green' : 'red', 'bold')
            ->print();

        $this->cliLine()
            ->add('Response: ', 'gray')
            ->add(\substr($response, 0, 200), 'white')
            ->print();

        $this->cliLine()
            ->add('Latency: ', 'gray')
            ->add("{$latencyMs}ms", 'cyan')
            ->print();

        if ($httpCode >= 200 && $httpCode < 300) {
            $this->cliLine()
                ->success('Webhook delivered successfully.')
                ->print();
            return self::SUCCESS;
        }

        $this->cliLine()
            ->error('Webhook delivery failed.')
            ->print();
        return self::FAILURE;
    }

    /**
     * Generate a realistic event object based on type.
     */
    private function generateEventObject(string $eventType): array
    {
        return match ($eventType) {
            'payment_intent.succeeded' => [
                'id' => 'pi_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'payment_intent',
                'amount' => 2000,
                'currency' => 'usd',
                'status' => 'succeeded',
            ],
            'payment_intent.payment_failed' => [
                'id' => 'pi_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'payment_intent',
                'amount' => 2000,
                'currency' => 'usd',
                'status' => 'requires_payment_method',
                'last_payment_error' => [
                    'code' => 'card_declined',
                    'message' => 'Your card was declined.',
                ],
            ],
            'customer.subscription.created' => [
                'id' => 'sub_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'subscription',
                'status' => 'active',
                'customer' => 'cus_test_' . \bin2hex(\random_bytes(8)),
            ],
            'customer.subscription.deleted' => [
                'id' => 'sub_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'subscription',
                'status' => 'canceled',
                'customer' => 'cus_test_' . \bin2hex(\random_bytes(8)),
            ],
            'invoice.paid' => [
                'id' => 'in_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'invoice',
                'status' => 'paid',
                'amount_paid' => 2000,
                'customer' => 'cus_test_' . \bin2hex(\random_bytes(8)),
            ],
            'invoice.payment_failed' => [
                'id' => 'in_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'invoice',
                'status' => 'open',
                'amount_due' => 2000,
                'customer' => 'cus_test_' . \bin2hex(\random_bytes(8)),
            ],
            default => [
                'id' => 'evt_test_' . \bin2hex(\random_bytes(8)),
                'object' => 'event',
                'type' => $eventType,
            ],
        };
    }
}
