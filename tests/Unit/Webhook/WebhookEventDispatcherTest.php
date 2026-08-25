<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Tests\Unit\Webhook;

use MonkeysLegion\Logger\LoggerInterface;
use MonkeysLegion\Stripe\Interface\WebhookEventHandlerInterface;
use MonkeysLegion\Stripe\Webhook\WebhookEventDispatcher;
use PHPUnit\Framework\TestCase;
use Stripe\Event;

class WebhookEventDispatcherTest extends TestCase
{
    private WebhookEventDispatcher $dispatcher;

    protected function setUp(): void
    {
        $this->dispatcher = new WebhookEventDispatcher(
            $this->createStub(LoggerInterface::class),
        );
    }

    public function testClassExists(): void
    {
        $this->assertTrue(\class_exists(WebhookEventDispatcher::class));
    }

    public function testAddHandler(): void
    {
        $handler = $this->createStub(WebhookEventHandlerInterface::class);
        $handler->method('getEventTypes')->willReturn(['charge.succeeded']);

        $this->dispatcher->addHandler($handler);

        $this->assertTrue($this->dispatcher->hasHandlers('charge.succeeded'));
        $this->assertFalse($this->dispatcher->hasHandlers('charge.failed'));
    }

    public function testDispatchCallsHandler(): void
    {
        $handler = $this->createMock(WebhookEventHandlerInterface::class);
        $handler->method('getEventTypes')->willReturn(['charge.succeeded']);
        $handler->expects($this->once())
            ->method('handle')
            ->willReturn(['success']);

        $this->dispatcher->addHandler($handler);

        $event = new Event();
        $event->type = 'charge.succeeded';

        $results = $this->dispatcher->dispatch($event);

        $this->assertCount(1, $results);
        $this->assertSame([['success']], $results);
    }

    public function testDispatchNoHandlersReturnsEmpty(): void
    {
        $event = new Event();
        $event->type = 'charge.succeeded';

        $results = $this->dispatcher->dispatch($event);

        $this->assertCount(0, $results);
    }

    public function testDispatchMultipleHandlers(): void
    {
        $handler1 = $this->createMock(WebhookEventHandlerInterface::class);
        $handler1->method('getEventTypes')->willReturn(['charge.succeeded']);
        $handler1->expects($this->once())
            ->method('handle')
            ->willReturn('result1');

        $handler2 = $this->createMock(WebhookEventHandlerInterface::class);
        $handler2->method('getEventTypes')->willReturn(['charge.succeeded']);
        $handler2->expects($this->once())
            ->method('handle')
            ->willReturn('result2');

        $this->dispatcher->addHandler($handler1);
        $this->dispatcher->addHandler($handler2);

        $event = new Event();
        $event->type = 'charge.succeeded';

        $results = $this->dispatcher->dispatch($event);

        $this->assertCount(2, $results);
        $this->assertSame(['result1', 'result2'], $results);
    }

    public function testGetRegisteredEventTypes(): void
    {
        $handler = $this->createStub(WebhookEventHandlerInterface::class);
        $handler->method('getEventTypes')->willReturn(['charge.succeeded', 'charge.failed']);

        $this->dispatcher->addHandler($handler);

        $types = $this->dispatcher->getRegisteredEventTypes();
        $this->assertContains('charge.succeeded', $types);
        $this->assertContains('charge.failed', $types);
    }

    public function testGetHandlers(): void
    {
        $handler = $this->createStub(WebhookEventHandlerInterface::class);
        $handler->method('getEventTypes')->willReturn(['charge.succeeded']);

        $this->dispatcher->addHandler($handler);

        $handlers = $this->dispatcher->getHandlers('charge.succeeded');
        $this->assertCount(1, $handlers);
        $this->assertSame($handler, $handlers[0]);
    }

    public function testGetHandlersForUnknownTypeReturnsEmpty(): void
    {
        $handlers = $this->dispatcher->getHandlers('unknown.type');
        $this->assertCount(0, $handlers);
    }

    public function testDispatchEmptyEvent(): void
    {
        $event = new Event();

        $results = $this->dispatcher->dispatch($event);

        $this->assertCount(0, $results);
    }

    public function testMultipleEventTypesOnOneHandler(): void
    {
        $handler = $this->createStub(WebhookEventHandlerInterface::class);
        $handler->method('getEventTypes')->willReturn([
            'charge.succeeded',
            'charge.failed',
            'charge.refunded',
        ]);

        $this->dispatcher->addHandler($handler);

        $this->assertTrue($this->dispatcher->hasHandlers('charge.succeeded'));
        $this->assertTrue($this->dispatcher->hasHandlers('charge.failed'));
        $this->assertTrue($this->dispatcher->hasHandlers('charge.refunded'));
        $this->assertFalse($this->dispatcher->hasHandlers('invoice.paid'));
    }
}
