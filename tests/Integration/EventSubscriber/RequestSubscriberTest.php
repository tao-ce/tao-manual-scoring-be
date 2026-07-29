<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\EventSubscriber;

use App\EventSubscriber\RequestSubscriber;
use Monolog\Handler\TestHandler;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Debug\TraceableEventDispatcher;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use App\Tests\Traits\SqlCountingTrait;

class RequestSubscriberTest extends KernelTestCase
{
    use SqlCountingTrait;

    /** @var TraceableEventDispatcher */
    private $dispatcher;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
    }

    public function testSubscribedEvents(): void
    {
        self::assertSame(
            [
                'kernel.request' => 'logRequest',
                'kernel.response' => 'logResponse',
            ],
            RequestSubscriber::getSubscribedEvents()
        );
    }

    public function testLogRequest(): void
    {
        $this->dispatcher->dispatch(
            new RequestEvent(static::$kernel, $this->getRequest(), 0),
            KernelEvents::REQUEST
        );

        $testHandler = $this->getTestHandler();

        self::assertTrue($testHandler->hasDebugThatContains('POST http://localhost/api/v1/auth/token/exchange'));
        self::assertTrue($testHandler->hasDebugThatContains('"sessionToken":"~hidden~"'));
    }

    public function testLogResponse(): void
    {
        $response = new Response('{"accessToken":"token","refreshToken": "token"}');

        $this->dispatcher->dispatch(
            new ResponseEvent(static::$kernel, $this->getRequest(), 0, $response),
            KernelEvents::RESPONSE
        );

        $testHandler = $this->getTestHandler();

        self::assertTrue($testHandler->hasDebugThatContains('HTTP 200: {"accessToken":"~hidden~","refreshToken":"~hidden~"}'));
    }

    private function getRequest(): Request
    {
        return Request::create(
            '/api/v1/auth/token/exchange',
            'POST',
            [],
            [],
            [],
            [],
            '{"sessionToken": "token-to-mask"}'
        );
    }

    private function getTestHandler(): TestHandler
    {
        $logger = self::getContainer()->get('monolog.logger.http');
        $handlers = $logger->getHandlers();

        foreach ($handlers as $handler) {
            if ($handler instanceof TestHandler) {
                return $handler;
            }
        }

        throw new RuntimeException('Oops, not exist "test" handler in monolog.');
    }
}
