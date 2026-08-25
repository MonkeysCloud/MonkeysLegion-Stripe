<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Cli\Command\Stripe;

use MonkeysLegion\Cli\Console\Attributes\Command as CommandAttr;
use MonkeysLegion\Cli\Console\Command;
use MonkeysLegion\Cli\Console\Traits\Cli;
use MonkeysLegion\Stripe\Storage\IdempotencyKeyManager;

/**
 * Clean up expired idempotency keys from the database.
 *
 * Usage: stripe:idempotency:cleanup
 */
#[CommandAttr('stripe:idempotency:cleanup', 'Clean up expired idempotency keys from the database')]
final class IdempotencyCleanupCommand extends Command
{
    use Cli;

    public function __construct(
        private readonly IdempotencyKeyManager $keyManager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->cliLine()
            ->info('Cleaning up expired idempotency keys...')
            ->print();

        $deleted = $this->keyManager->cleanup();

        $this->cliLine()
            ->success("Removed {$deleted} expired key(s).")
            ->print();

        return self::SUCCESS;
    }
}
