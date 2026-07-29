<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\DataPolicy;

use App\MessageHandler\DataPolicy\RemovalRequestMessageHandler;
use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleaner;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class RemovalRequestMessageHandlerTest extends TestCase
{
    public function testDispatchesRemovedOnSuccess(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleaner::class);

        $bus = $this->createMock(MessageBusInterface::class);

        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::callback(function ($msg) {
                return $msg instanceof RemovalConfirmationMessage && $msg->status === 'removed';
            }))
            ->willReturnCallback(function ($msg) {
                return new Envelope($msg);
            });


        $handler = new RemovalRequestMessageHandler($pg, $bus, new NullLogger());


        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testNonOwnerEarlyReturnDoesNotCallCleanerOrDispatch(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleaner::class);
        $pg->expects(self::never())->method('deleteByUserOrDeliveryExecutions');

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');

        $handler = new RemovalRequestMessageHandler($pg, $bus, new NullLogger());

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: 'someone-else',
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testCleanerInvocationArguments(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleaner::class);
        $pg->expects(self::once())
            ->method('deleteByUserOrDeliveryExecutions')
            ->with('user-123', ['de1', 'de2']);

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::isInstanceOf(RemovalConfirmationMessage::class))
            ->willReturnCallback(function ($msg) {
                return new Envelope($msg);
            });


        $handler = new RemovalRequestMessageHandler($pg, $bus, new NullLogger());

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'user-123',
            uniqueId: 'req-1',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1', 'de2']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }

    public function testDispatchesFailedWhenCleanerThrows(): void
    {
        $pg = $this->createMock(DataPolicyTestResultsCleaner::class);
        $pg->method('deleteByUserOrDeliveryExecutions')->willThrowException(new \RuntimeException('boom'));

        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())
            ->method('dispatch')
            ->with(self::callback(function ($msg) {
                return $msg instanceof RemovalConfirmationMessage && $msg->status === 'failed';
            }))
            ->willReturnCallback(function ($msg) {
                return new Envelope($msg);
            });


        $handler = new RemovalRequestMessageHandler($pg, $bus, new NullLogger());

        $handler(new RemovalRequestMessage(
            tenantId: 't',
            dataSubjectRawId: 'u',
            uniqueId: 'id',
            ownerApp: RemovalRequestMessage::ALLOWED_OWNER_APP,
            storageType: 'elasticsearch',
            metadata: ['deliveryExecutions' => ['de1']],
            policyId: 'p',
            policyVersion: '1',
        ));
    }
}
