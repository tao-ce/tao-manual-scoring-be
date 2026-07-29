<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\SessionInterruptedSubscriber;
use App\HttpKernel\Exception\SessionInterruptedHttpException;
use App\Responder\SerializerResponder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class SessionInterruptedSubscriberTest extends TestCase
{
    private SessionInterruptedSubscriber $subject;
    private SerializerResponder|MockObject $responder;

    protected function setUp(): void
    {
        $this->responder = $this->createMock(SerializerResponder::class);
        $this->subject = new SessionInterruptedSubscriber($this->responder);
    }

    public function testSubscribedEvents(): void
    {
        $this->assertSame(
            [KernelEvents::EXCEPTION => ['onKernelException', 10]],
            SessionInterruptedSubscriber::getSubscribedEvents()
        );
    }

    public function testOnKernelExceptionWithSessionInterruptedHttpException(): void
    {
        $exception = new SessionInterruptedHttpException();
        $event = new ExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            new Request(),
            HttpKernelInterface::MAIN_REQUEST,
            $exception
        );

        $response = new JsonResponse();
        $this->responder
            ->expects($this->once())
            ->method('createJsonResponse')
            ->with(
                [
                    'message' => $exception->getMessage(),
                    'interrupted' => true
                ],
                $exception->getStatusCode()
            )
            ->willReturn($response);

        $this->subject->onKernelException($event);

        $this->assertSame($response, $event->getResponse());
    }

    public function testOnKernelExceptionWithOtherException(): void
    {
        $exception = new \Exception('Other exception');
        $event = new ExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            new Request(),
            HttpKernelInterface::MAIN_REQUEST,
            $exception
        );

        $this->responder
            ->expects($this->never())
            ->method('createJsonResponse');

        $this->subject->onKernelException($event);

        $this->assertNull($event->getResponse());
    }
}
