<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Middleware;

use OAT\Library\GraderMessengerBridge\Message\Command\SendScoresCommand;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\BusNameStamp;
use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\FullRemovalConfirmationMessage;

/**
 * If we are publishing a message to another Symfony application, its worker will try to look up the bus based
 * on the provided `BusNameStamp`, because the `messenger:consume` command is using `RoutableMessageBus`.
 *
 * Since the value of the `BusNameStamp` contains the name of the sender bus, Messenger won't able to handle it
 * on the receiver side. Without the `BusNameStamp`, the `RoutableMessageBus` will fall back to the default bus.
 */
class RemoveBusNameStampFromNonInternalMessagesMiddleware implements MiddlewareInterface
{
    private const NON_INTERNAL_MESSAGE_TYPES = [
        SendScoresCommand::class,
        RemovalConfirmationMessage::class,
        FullRemovalConfirmationMessage::class,
    ];

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        foreach (self::NON_INTERNAL_MESSAGE_TYPES as $messageType) {
            if ($envelope->getMessage() instanceof $messageType) {
                $envelope = $envelope->withoutStampsOfType(BusNameStamp::class);
                break;
            }
        }

        return $stack->next()->handle($envelope, $stack);
    }
}
