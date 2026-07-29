<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Middleware;

use App\Messenger\Message\DataPolicy\FullRemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Middleware\RemoveBusNameStampFromNonInternalMessagesMiddleware;
use OAT\Library\GraderMessengerBridge\Message\Command\SendScoresCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\BusNameStamp;

final class RemoveBusNameStampFromNonInternalMessagesMiddlewareTest extends TestCase
{
    private StackInterface $noopStack;

    protected function setUp(): void
    {
        parent::setUp();

        $this->noopStack = new class implements StackInterface {
            public function next(): MiddlewareInterface
            {
                return new class implements MiddlewareInterface {
                    public function handle(Envelope $envelope, StackInterface $stack): Envelope
                    {
                        return $envelope;
                    }
                };
            }
        };
    }

    public function testRemovesBusNameStampFromNonInternalMessage(): void
    {
        $middleware = new RemoveBusNameStampFromNonInternalMessagesMiddleware();

        $envelope = (new Envelope($this->createMock(SendScoresCommand::class)))
            ->with(new BusNameStamp('bus.to.remove'));



        $result = $middleware->handle($envelope, $this->noopStack);



        self::assertCount(0, $result->all(BusNameStamp::class));
    }

    public function testDoesNotRemoveBusNameStampForInternalMessage(): void
    {
        $middleware = new RemoveBusNameStampFromNonInternalMessagesMiddleware();

        $internalMessage = new class {};

        $envelope = (new Envelope($internalMessage))
            ->with(new BusNameStamp('bus.to.keep'));

        $result = $middleware->handle($envelope, $this->noopStack);



        self::assertCount(1, $result->all(BusNameStamp::class));
    }

    public function testRemovesBusNameStampFromDataPolicyConfirmationMessages(): void
    {
        $middleware = new RemoveBusNameStampFromNonInternalMessagesMiddleware();

        $messages = [
            $this->createMock(RemovalConfirmationMessage::class),
            $this->createMock(FullRemovalConfirmationMessage::class),
        ];

        foreach ($messages as $message) {
            $envelope = (new Envelope($message))->with(new BusNameStamp('bus.to.remove'));
            $result = $middleware->handle($envelope, $this->noopStack);

            self::assertCount(0, $result->all(BusNameStamp::class));
        }
    }
}
