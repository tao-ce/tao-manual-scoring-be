<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\EventSubscriber;

use App\EventSubscriber\ErrorHandlerSubscriber;
use App\Responder\SerializerResponder;
use App\Tests\Traits\LoggerTestingTrait;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelEvents;
use App\Tests\Traits\SqlCountingTrait;

class ErrorHandlerSubscriberTest extends KernelTestCase
{
    use SqlCountingTrait;

    use LoggerTestingTrait;

    private ErrorHandlerSubscriber $subject;
    private SerializerResponder|MockObject $responder;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->setUpTestLogHandler();

        $this->responder = $this->createMock(SerializerResponder::class);

        /** @var LoggerInterface $logger */
        $logger = static::getContainer()->get(LoggerInterface::class);
        $this->subject = new ErrorHandlerSubscriber($logger, $this->responder);
    }

    public function testSubscribedEvents(): void
    {
        $this->assertSame(
            [KernelEvents::EXCEPTION => 'onKernelException'],
            ErrorHandlerSubscriber::getSubscribedEvents()
        );
    }
}
