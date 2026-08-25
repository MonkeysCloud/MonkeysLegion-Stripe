<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Logging;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Logger\Handler\NullHandler;
use MonkeysLegion\Logger\Logger;
use MonkeysLegion\Logger\LoggerInterface;

/**
 * Tracks Stripe API call metrics: counts, latency, success/error rates.
 *
 * Metrics are stored in memory for the request lifecycle and optionally
 * persisted to the database for historical analysis.
 *
 * Usage:
 *   $metrics = new StripeMetrics($connection, $logger);
 *   $metrics->record('paymentIntents', 'create', 45.2, true);
 *   $summary = $metrics->getSummary();
 *   $byResource = $metrics->getByResource('paymentIntents');
 */
class StripeMetrics
{
    /** @var array<string, array{total: int, success: int, error: int, latency_total: float, latency_max: float, latency_min: float}> */
    private array $calls = [];

    private int $startTime;

    public function __construct(
        private readonly ?ConnectionInterface $connection = null,
        private ?LoggerInterface $logger = null,
    ) {
        $this->logger ??= new Logger(handlers: [new NullHandler()]);
        $this->startTime = \time();
    }

    /**
     * Record an API call metric.
     *
     * @param string $resource Stripe resource (e.g., 'paymentIntents')
     * @param string $operation Operation (e.g., 'create', 'retrieve')
     * @param float $latencyMs Latency in milliseconds
     * @param bool $success Whether the call succeeded
     * @param string|null $errorCode Error code if failed
     */
    public function record(
        string $resource,
        string $operation,
        float $latencyMs,
        bool $success,
        ?string $errorCode = null,
    ): void {
        $key = "{$resource}.{$operation}";

        if (!isset($this->calls[$key])) {
            $this->calls[$key] = [
                'total' => 0,
                'success' => 0,
                'error' => 0,
                'latency_total' => 0.0,
                'latency_max' => 0.0,
                'latency_min' => \PHP_FLOAT_MAX,
            ];
        }

        $this->calls[$key]['total']++;
        $this->calls[$key]['latency_total'] += $latencyMs;
        $this->calls[$key]['latency_max'] = \max($this->calls[$key]['latency_max'], $latencyMs);
        $this->calls[$key]['latency_min'] = \min($this->calls[$key]['latency_min'], $latencyMs);

        if ($success) {
            $this->calls[$key]['success']++;
        } else {
            $this->calls[$key]['error']++;
        }

        $this->logger->debug("StripeMetrics: Recorded {$key}", [
            'resource' => $resource,
            'operation' => $operation,
            'latency_ms' => \round($latencyMs, 2),
            'success' => $success,
            'error_code' => $errorCode,
        ]);
    }

    /**
     * Get overall metrics summary.
     *
     * @return array{
     *     total_calls: int,
     *     success: int,
     *     errors: int,
     *     avg_latency_ms: float,
     *     max_latency_ms: float,
     *     error_rate: float,
     *     uptime_seconds: int,
     *     resources: array<string, array{total: int, success: int, error: int, avg_latency_ms: float, max_latency_ms: float, min_latency_ms: float, error_rate: float}>
     * }
     */
    public function getSummary(): array
    {
        $totalCalls = 0;
        $totalSuccess = 0;
        $totalErrors = 0;
        $latencyTotal = 0.0;
        $latencyMax = 0.0;
        $resources = [];

        foreach ($this->calls as $key => $data) {
            $totalCalls += $data['total'];
            $totalSuccess += $data['success'];
            $totalErrors += $data['error'];
            $latencyTotal += $data['latency_total'];
            $latencyMax = \max($latencyMax, $data['latency_max']);

            $avgLatency = $data['total'] > 0 ? $data['latency_total'] / $data['total'] : 0.0;
            $errorRate = $data['total'] > 0 ? $data['error'] / $data['total'] * 100 : 0.0;

            $resources[$key] = [
                'total' => $data['total'],
                'success' => $data['success'],
                'error' => $data['error'],
                'avg_latency_ms' => \round($avgLatency, 2),
                'max_latency_ms' => \round($data['latency_max'], 2),
                'min_latency_ms' => \round($data['latency_min'] === \PHP_FLOAT_MAX ? 0.0 : $data['latency_min'], 2),
                'error_rate' => \round($errorRate, 2),
            ];
        }

        $avgLatency = $totalCalls > 0 ? $latencyTotal / $totalCalls : 0.0;
        $errorRate = $totalCalls > 0 ? $totalErrors / $totalCalls * 100 : 0.0;

        return [
            'total_calls' => $totalCalls,
            'success' => $totalSuccess,
            'errors' => $totalErrors,
            'avg_latency_ms' => \round($avgLatency, 2),
            'max_latency_ms' => \round($latencyMax, 2),
            'error_rate' => \round($errorRate, 2),
            'uptime_seconds' => \time() - $this->startTime,
            'resources' => $resources,
        ];
    }

    /**
     * Get metrics for a specific resource.
     *
     * @return array{total: int, success: int, error: int, avg_latency_ms: float, max_latency_ms: float, min_latency_ms: float, error_rate: float}|null
     */
    public function getByResource(string $resource): ?array
    {
        $total = 0;
        $success = 0;
        $error = 0;
        $latencyTotal = 0.0;
        $latencyMax = 0.0;
        $latencyMin = \PHP_FLOAT_MAX;
        $found = false;

        foreach ($this->calls as $key => $data) {
            if (\str_starts_with($key, $resource . '.')) {
                $found = true;
                $total += $data['total'];
                $success += $data['success'];
                $error += $data['error'];
                $latencyTotal += $data['latency_total'];
                $latencyMax = \max($latencyMax, $data['latency_max']);
                $latencyMin = \min($latencyMin, $data['latency_min']);
            }
        }

        if (!$found) {
            return null;
        }

        $avgLatency = $total > 0 ? $latencyTotal / $total : 0.0;
        $errorRate = $total > 0 ? $error / $total * 100 : 0.0;

        return [
            'total' => $total,
            'success' => $success,
            'error' => $error,
            'avg_latency_ms' => \round($avgLatency, 2),
            'max_latency_ms' => \round($latencyMax, 2),
            'min_latency_ms' => \round($latencyMin === \PHP_FLOAT_MAX ? 0.0 : $latencyMin, 2),
            'error_rate' => \round($errorRate, 2),
        ];
    }

    /**
     * Get metrics for a specific operation.
     *
     * @return array{total: int, success: int, error: int, avg_latency_ms: float, max_latency_ms: float, min_latency_ms: float, error_rate: float}|null
     */
    public function getByOperation(string $operation): ?array
    {
        $total = 0;
        $success = 0;
        $error = 0;
        $latencyTotal = 0.0;
        $latencyMax = 0.0;
        $latencyMin = \PHP_FLOAT_MAX;
        $found = false;

        foreach ($this->calls as $key => $data) {
            $parts = \explode('.', $key);
            if (isset($parts[1]) && $parts[1] === $operation) {
                $found = true;
                $total += $data['total'];
                $success += $data['success'];
                $error += $data['error'];
                $latencyTotal += $data['latency_total'];
                $latencyMax = \max($latencyMax, $data['latency_max']);
                $latencyMin = \min($latencyMin, $data['latency_min']);
            }
        }

        if (!$found) {
            return null;
        }

        $avgLatency = $total > 0 ? $latencyTotal / $total : 0.0;
        $errorRate = $total > 0 ? $error / $total * 100 : 0.0;

        return [
            'total' => $total,
            'success' => $success,
            'error' => $error,
            'avg_latency_ms' => \round($avgLatency, 2),
            'max_latency_ms' => \round($latencyMax, 2),
            'min_latency_ms' => \round($latencyMin === \PHP_FLOAT_MAX ? 0.0 : $latencyMin, 2),
            'error_rate' => \round($errorRate, 2),
        ];
    }

    /**
     * Reset all collected metrics.
     */
    public function reset(): void
    {
        $this->calls = [];
        $this->startTime = \time();
    }

    /**
     * Persist current metrics to the database.
     *
     * @return int Number of rows inserted
     */
    public function flush(): int
    {
        if ($this->connection === null) {
            return 0;
        }

        $inserted = 0;

        foreach ($this->calls as $key => $data) {
            $parts = \explode('.', $key);
            $resource = $parts[0] ?? 'unknown';
            $operation = $parts[1] ?? 'unknown';

            $avgLatency = $data['total'] > 0 ? $data['latency_total'] / $data['total'] : 0.0;
            $errorRate = $data['total'] > 0 ? $data['error'] / $data['total'] * 100 : 0.0;

            $this->connection->query(
                'INSERT INTO stripe_metrics (resource, operation, total_calls, success_count, error_count, avg_latency_ms, max_latency_ms, min_latency_ms, error_rate, recorded_at)
                 VALUES (:resource, :operation, :total, :success, :error, :avgLatency, :maxLatency, :minLatency, :errorRate, NOW())',
                [
                    'resource' => $resource,
                    'operation' => $operation,
                    'total' => $data['total'],
                    'success' => $data['success'],
                    'error' => $data['error'],
                    'avgLatency' => \round($avgLatency, 2),
                    'maxLatency' => \round($data['latency_max'], 2),
                    'minLatency' => \round($data['latency_min'] === \PHP_FLOAT_MAX ? 0.0 : $data['latency_min'], 2),
                    'errorRate' => \round($errorRate, 2),
                ],
            );

            $inserted++;
        }

        $this->logger->info('StripeMetrics: Flushed metrics to database', [
            'rows_inserted' => $inserted,
        ]);

        return $inserted;
    }

    /**
     * Get the database table creation SQL.
     */
    public static function getCreateTableSQL(): string
    {
        return <<<'SQL'
            CREATE TABLE IF NOT EXISTS stripe_metrics (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                resource VARCHAR(64) NOT NULL,
                operation VARCHAR(64) NOT NULL,
                total_calls INT UNSIGNED NOT NULL DEFAULT 0,
                success_count INT UNSIGNED NOT NULL DEFAULT 0,
                error_count INT UNSIGNED NOT NULL DEFAULT 0,
                avg_latency_ms DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                max_latency_ms DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                min_latency_ms DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                error_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                recorded_at DATETIME NOT NULL,
                INDEX idx_resource (resource),
                INDEX idx_operation (operation),
                INDEX idx_recorded_at (recorded_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL;
    }
}
