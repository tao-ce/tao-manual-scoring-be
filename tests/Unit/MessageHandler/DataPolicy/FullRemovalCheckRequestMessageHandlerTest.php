<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\DataPolicy;

use App\MessageHandler\DataPolicy\FullRemovalCheckRequestMessageHandler;
use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\FullRemovalConfirmationMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleaner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class FullRemovalCheckRequestMessageHandlerTest extends TestCase
{
    public function testNonOwnerEarlyReturnDoesNotCallCleanerOrDispatch(): void
    {
        $cleaner = $this->createMock(DataPolicyTestResultsCleaner::class);
        $cleaner->expects(self::never())->method('isFullyRemoved');

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');

        $handler = new FullRemovalCheckRequestMessageHandler($cleaner, $bus);
        $handler(new FullRemovalCheckRequestMessage('t', 'u', 'someone-else', 'p', '1'));
    }

    public function testNoDispatchWhenDataFound(): void
    {

        $cleaner = $this->createMock(DataPolicyTestResultsCleaner::class);
        $cleaner->expects(self::once())
            ->method('isFullyRemoved')
            ->with('u')
            ->willReturn(false);

        $bus = $this->createMock(MessageBusInterface::class);

        $bus->expects(self::never())->method('dispatch');

        $handler = new FullRemovalCheckRequestMessageHandler($cleaner, $bus);
        $handler(new FullRemovalCheckRequestMessage('t', 'u', FullRemovalCheckRequestMessage::ALLOWED_OWNER_APP, 'p', '1'));
    }

    public function testDispatchWhenNoData(): void
    {
        $cleaner = $this->createMock(DataPolicyTestResultsCleaner::class);
        $cleaner->expects(self::once())
            ->method('isFullyRemoved')
            ->with('u')
            ->willReturn(true);

        $bus = $this->createMock(MessageBusInterface::class);

        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::isInstanceOf(FullRemovalConfirmationMessage::class))
            ->willReturnCallback(function ($msg) {
                return new Envelope($msg);
            });


        $handler = new FullRemovalCheckRequestMessageHandler($cleaner, $bus);
        $handler(new FullRemovalCheckRequestMessage('t', 'u', FullRemovalCheckRequestMessage::ALLOWED_OWNER_APP, 'p', '1'));
    }
}
