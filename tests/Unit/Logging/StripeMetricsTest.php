<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Logging;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Logging\StripeMetrics;
use PHPUnit\Framework\TestCase;

class StripeMetricsTest extends TestCase
{
    private StripeMetrics $metrics;

    protected function setUp(): void
    {
        $this->metrics = new StripeMetrics();
    }

    public function testRecordSuccessfulCall(): void
    {
        $this->metrics->record('paymentIntents', 'create', 45.2, true);

        $summary = $this->metrics->getSummary();

        $this->assertSame(1, $summary['total_calls']);
        $this->assertSame(1, $summary['success']);
        $this->assertSame(0, $summary['errors']);
        $this->assertSame(45.2, $summary['avg_latency_ms']);
        $this->assertSame(45.2, $summary['max_latency_ms']);
        $this->assertSame(0.0, $summary['error_rate']);
    }

    public function testRecordFailedCall(): void
    {
        $this->metrics->record('paymentIntents', 'create', 120.5, false, 'card_declined');

        $summary = $this->metrics->getSummary();

        $this->assertSame(1, $summary['total_calls']);
        $this->assertSame(0, $summary['success']);
        $this->assertSame(1, $summary['errors']);
        $this->assertSame(100.0, $summary['error_rate']);
    }

    public function testMultipleCallsAggregated(): void
    {
        $this->metrics->record('paymentIntents', 'create', 40.0, true);
        $this->metrics->record('paymentIntents', 'create', 60.0, true);
        $this->metrics->record('paymentIntents', 'retrieve', 20.0, true);
        $this->metrics->record('paymentIntents', 'create', 100.0, false, 'rate_limit');

        $summary = $this->metrics->getSummary();

        $this->assertSame(4, $summary['total_calls']);
        $this->assertSame(3, $summary['success']);
        $this->assertSame(1, $summary['errors']);
        $this->assertSame(25.0, $summary['error_rate']);
        // Avg: (40 + 60 + 20 + 100) / 4 = 55.0
        $this->assertSame(55.0, $summary['avg_latency_ms']);
        // Max: 100.0
        $this->assertSame(100.0, $summary['max_latency_ms']);
    }

    public function testGetByResourceReturnsAggregatedMetrics(): void
    {
        $this->metrics->record('paymentIntents', 'create', 40.0, true);
        $this->metrics->record('paymentIntents', 'retrieve', 20.0, true);
        $this->metrics->record('customers', 'create', 30.0, true);

        $result = $this->metrics->getByResource('paymentIntents');

        $this->assertNotNull($result);
        $this->assertSame(2, $result['total']);
        $this->assertSame(2, $result['success']);
        $this->assertSame(0, $result['error']);
        $this->assertSame(30.0, $result['avg_latency_ms']);
    }

    public function testGetByResourceReturnsNullForUnknown(): void
    {
        $this->assertNull($this->metrics->getByResource('unknown'));
    }

    public function testGetByOperationReturnsAggregatedMetrics(): void
    {
        $this->metrics->record('paymentIntents', 'create', 40.0, true);
        $this->metrics->record('customers', 'create', 30.0, true);
        $this->metrics->record('paymentIntents', 'retrieve', 20.0, true);

        $result = $this->metrics->getByOperation('create');

        $this->assertNotNull($result);
        $this->assertSame(2, $result['total']);
        $this->assertSame(35.0, $result['avg_latency_ms']);
    }

    public function testGetByOperationReturnsNullForUnknown(): void
    {
        $this->assertNull($this->metrics->getByOperation('unknown'));
    }

    public function testResetClearsMetrics(): void
    {
        $this->metrics->record('paymentIntents', 'create', 45.2, true);

        $this->metrics->reset();

        $summary = $this->metrics->getSummary();
        $this->assertSame(0, $summary['total_calls']);
    }

    public function testLatencyMinMaxTracked(): void
    {
        $this->metrics->record('paymentIntents', 'create', 10.0, true);
        $this->metrics->record('paymentIntents', 'create', 50.0, true);
        $this->metrics->record('paymentIntents', 'create', 30.0, true);

        $byResource = $this->metrics->getByResource('paymentIntents');

        $this->assertNotNull($byResource);
        $this->assertSame(10.0, $byResource['min_latency_ms']);
        $this->assertSame(50.0, $byResource['max_latency_ms']);
        $this->assertSame(30.0, $byResource['avg_latency_ms']);
    }

    public function testSummaryIncludesUptime(): void
    {
        $summary = $this->metrics->getSummary();

        $this->assertArrayHasKey('uptime_seconds', $summary);
        $this->assertIsInt($summary['uptime_seconds']);
        $this->assertGreaterThanOrEqual(0, $summary['uptime_seconds']);
    }

    public function testSummaryResourcesKeyPopulated(): void
    {
        $this->metrics->record('paymentIntents', 'create', 40.0, true);
        $this->metrics->record('customers', 'create', 30.0, true);

        $summary = $this->metrics->getSummary();

        $this->assertArrayHasKey('paymentIntents.create', $summary['resources']);
        $this->assertArrayHasKey('customers.create', $summary['resources']);
        $this->assertSame(1, $summary['resources']['paymentIntents.create']['total']);
        $this->assertSame(1, $summary['resources']['customers.create']['total']);
    }

    public function testFlushWithoutDatabaseReturnsZero(): void
    {
        $metrics = new StripeMetrics();
        $metrics->record('paymentIntents', 'create', 40.0, true);

        $inserted = $metrics->flush();

        $this->assertSame(0, $inserted);
    }

    public function testFlushWithDatabasePersistsMetrics(): void
    {
        $connection = $this->createStub(ConnectionInterface::class);
        $logger = $this->createStub(LoggerInterface::class);

        $metrics = new StripeMetrics($connection, $logger);
        $metrics->record('paymentIntents', 'create', 40.0, true);
        $metrics->record('customers', 'create', 30.0, false, 'invalid');

        $inserted = $metrics->flush();

        $this->assertSame(2, $inserted);
    }

    public function testGetCreateTableSQLReturnsValidSQL(): void
    {
        $sql = StripeMetrics::getCreateTableSQL();

        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('stripe_metrics', $sql);
        $this->assertStringContainsString('resource', $sql);
        $this->assertStringContainsString('operation', $sql);
        $this->assertStringContainsString('avg_latency_ms', $sql);
        $this->assertStringContainsString('error_rate', $sql);
    }

    public function testEmptyMetricsReturnZeroSummary(): void
    {
        $summary = $this->metrics->getSummary();

        $this->assertSame(0, $summary['total_calls']);
        $this->assertSame(0, $summary['success']);
        $this->assertSame(0, $summary['errors']);
        $this->assertSame(0.0, $summary['avg_latency_ms']);
        $this->assertSame(0.0, $summary['max_latency_ms']);
        $this->assertSame(0.0, $summary['error_rate']);
        $this->assertEmpty($summary['resources']);
    }
}
