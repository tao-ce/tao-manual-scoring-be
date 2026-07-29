<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\DataPolicy;

use App\Messenger\Message\DataPolicy\RemovalConfirmationMessage;
use App\Messenger\Message\DataPolicy\RemovalRequestMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleaner;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

#[AsMessageHandler]
final readonly class RemovalRequestMessageHandler
{
    public function __construct(
        private DataPolicyTestResultsCleaner $postgresCleaner,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(RemovalRequestMessage $message): void
    {
        if (!$message->isOwner()) {
            // Multiple apps send messages here; silently skip non-owned messages
            return;
        }

        $errors = [];
        try {
            $deliveryExecutionIds = $message->deliveryExecutions();

            $this->postgresCleaner->deleteByUserOrDeliveryExecutions($message->dataSubjectRawId, $deliveryExecutionIds);

            $this->messageBus->dispatch(RemovalConfirmationMessage::removed($message));
        } catch (Throwable $e) {
            $errors[] = [
                'message' => $e->getMessage(),
                'type' => get_class($e),
            ];

            $this->logger->error('Removal request processing failed', [
                'exception' => $e,
                'messageId' => $message->uniqueId,
            ]);

            $this->messageBus->dispatch(RemovalConfirmationMessage::failed($message, $errors));
        }
    }
}
