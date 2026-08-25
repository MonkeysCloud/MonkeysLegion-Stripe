<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Cli\Command\Stripe;

use MonkeysLegion\Cli\Console\Attributes\Command as CommandAttr;
use MonkeysLegion\Cli\Console\Command;
use MonkeysLegion\Cli\Console\Traits\Cli;
use MonkeysLegion\Stripe\Enum\WebhookEventTypes;

/**
 * List available Stripe webhook event types.
 *
 * Usage: stripe:event-types [--filter=charge]
 */
#[CommandAttr('stripe:event-types', 'List available Stripe webhook event types')]
final class EventTypesCommand extends Command
{
    use Cli;

    public function handle(): int
    {
        $filter = $this->option('filter');

        $reflection = new \ReflectionClass(WebhookEventTypes::class);
        $constants = $reflection->getConstants();

        if ($filter) {
            $constants = \array_filter(
                $constants,
                static fn (string $value) => \str_contains($value, $filter),
            );
        }

        if (empty($constants)) {
            $this->cliLine()
                ->warning('No event types found matching filter.')
                ->print();
            return self::SUCCESS;
        }

        $this->cliLine()
            ->info('Stripe Webhook Event Types (' . \count($constants) . ' total):')
            ->print();

        $this->line('');

        foreach ($constants as $name => $value) {
            $this->cliLine()
                ->add('  ', 'white')
                ->add($name, 'cyan', 'bold')
                ->add(' = ', 'gray')
                ->add($value, 'white')
                ->print();
        }

        return self::SUCCESS;
    }
}
