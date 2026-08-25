<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Cli\Command\Stripe;

use MonkeysLegion\Cli\Console\Attributes\Command as CommandAttr;
use MonkeysLegion\Cli\Console\Command;
use MonkeysLegion\Cli\Console\Traits\Cli;
use MonkeysLegion\Stripe\Logging\StripeMetrics;

/**
 * Flush in-memory Stripe metrics to the database.
 *
 * Usage: stripe:metrics:flush
 */
#[CommandAttr('stripe:metrics:flush', 'Flush in-memory Stripe metrics to the database')]
final class MetricsFlushCommand extends Command
{
    use Cli;

    public function __construct(
        private readonly StripeMetrics $metrics,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->cliLine()
            ->info('Flushing Stripe metrics to database...')
            ->print();

        $inserted = $this->metrics->flush();

        if ($inserted === 0) {
            $this->cliLine()
                ->warning('No metrics to flush (database not configured or no data collected).')
                ->print();
            return self::SUCCESS;
        }

        $this->cliLine()
            ->success("Flushed {$inserted} metric records to database.")
            ->print();

        $this->metrics->reset();

        $this->cliLine()
            ->info('In-memory metrics reset.')
            ->print();

        return self::SUCCESS;
    }
}
