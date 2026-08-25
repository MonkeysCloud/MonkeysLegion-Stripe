<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Cli\Command\Stripe;

use MonkeysLegion\Cli\Console\Attributes\Command as CommandAttr;
use MonkeysLegion\Cli\Console\Command;
use MonkeysLegion\Cli\Console\Traits\Cli;
use MonkeysLegion\Stripe\Logging\StripeMetrics;

/**
 * Display Stripe API metrics summary.
 *
 * Usage: stripe:metrics [--resource=paymentIntents] [--reset]
 */
#[CommandAttr('stripe:metrics', 'Display Stripe API metrics summary')]
final class MetricsCommand extends Command
{
    use Cli;

    public function __construct(
        private readonly StripeMetrics $metrics,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $resource = $this->option('resource');
        $reset = $this->option('reset');

        if ($reset) {
            $this->metrics->reset();
            $this->cliLine()
                ->success('Metrics reset successfully.')
                ->print();
            return self::SUCCESS;
        }

        if ($resource) {
            return $this->showResourceMetrics($resource);
        }

        return $this->showSummary();
    }

    private function showSummary(): int
    {
        $summary = $this->metrics->getSummary();

        $this->cliLine()
            ->info('Stripe API Metrics')
            ->print();

        $this->line('');

        $this->cliLine()
            ->add('  Total Calls:    ', 'white')
            ->add((string) $summary['total_calls'], 'cyan', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Success:        ', 'white')
            ->add((string) $summary['success'], 'green', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Errors:         ', 'white')
            ->add((string) $summary['errors'], 'red', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Error Rate:     ', 'white')
            ->add($summary['error_rate'] . '%', $summary['error_rate'] > 5 ? 'red' : 'green')
            ->print();

        $this->cliLine()
            ->add('  Avg Latency:    ', 'white')
            ->add($summary['avg_latency_ms'] . 'ms', 'cyan')
            ->print();

        $this->cliLine()
            ->add('  Max Latency:    ', 'white')
            ->add($summary['max_latency_ms'] . 'ms', 'yellow')
            ->print();

        $this->cliLine()
            ->add('  Uptime:         ', 'white')
            ->add($summary['uptime_seconds'] . 's', 'gray')
            ->print();

        if (!empty($summary['resources'])) {
            $this->line('');
            $this->cliLine()
                ->info('By Resource:')
                ->print();

            foreach ($summary['resources'] as $key => $data) {
                $this->cliLine()
                    ->add('  ', 'white')
                    ->add($key, 'cyan', 'bold')
                    ->add(' — ', 'gray')
                    ->add($data['total'] . ' calls', 'white')
                    ->add(', ', 'gray')
                    ->add($data['avg_latency_ms'] . 'ms avg', 'cyan')
                    ->add(', ', 'gray')
                    ->add($data['error_rate'] . '% errors', $data['error_rate'] > 5 ? 'red' : 'green')
                    ->print();
            }
        }

        return self::SUCCESS;
    }

    private function showResourceMetrics(string $resource): int
    {
        $result = $this->metrics->getByResource($resource);

        if ($result === null) {
            $this->cliLine()
                ->error('No metrics found for resource: ')
                ->add($resource, 'cyan')
                ->print();
            return self::FAILURE;
        }

        $this->cliLine()
            ->info("Metrics for {$resource}:")
            ->print();

        $this->line('');

        $this->cliLine()
            ->add('  Total Calls:    ', 'white')
            ->add((string) $result['total'], 'cyan', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Success:        ', 'white')
            ->add((string) $result['success'], 'green', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Errors:         ', 'white')
            ->add((string) $result['error'], 'red', 'bold')
            ->print();

        $this->cliLine()
            ->add('  Error Rate:     ', 'white')
            ->add($result['error_rate'] . '%', $result['error_rate'] > 5 ? 'red' : 'green')
            ->print();

        $this->cliLine()
            ->add('  Avg Latency:    ', 'white')
            ->add($result['avg_latency_ms'] . 'ms', 'cyan')
            ->print();

        $this->cliLine()
            ->add('  Max Latency:    ', 'white')
            ->add($result['max_latency_ms'] . 'ms', 'yellow')
            ->print();

        $this->cliLine()
            ->add('  Min Latency:    ', 'white')
            ->add($result['min_latency_ms'] . 'ms', 'green')
            ->print();

        return self::SUCCESS;
    }
}
