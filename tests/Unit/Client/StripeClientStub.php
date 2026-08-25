<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Client;

use Stripe\StripeClient;

/**
 * Test double for StripeClient that properly handles __get magic method.
 */
class StripeClientStub extends StripeClient
{
    /** @var array<string, object> */
    private array $services = [];

    /**
     * @param array<string, object> $services
     */
    public function __construct(array $services = [])
    {
        $this->services = $services;
    }

    /**
     * @param string $name
     * @return object
     */
    public function __get($name)
    {
        return $this->services[$name] ?? new \stdClass();
    }
}
