<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\DataPolicy;

use App\Messenger\Message\DataPolicy\FullRemovalCheckRequestMessage;
use App\Messenger\Message\DataPolicy\FullRemovalConfirmationMessage;
use App\Service\DataPolicy\DataPolicyTestResultsCleaner;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class FullRemovalCheckRequestMessageHandler
{
    public function __construct(
        private DataPolicyTestResultsCleaner $testResultsCleaner,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function __invoke(FullRemovalCheckRequestMessage $message): void
    {
        if (!$message->isOwner()) {
            // Multiple apps send messages here; silently skip non-owned messages
            return;
        }

        // Validation Silence: if any data found => no confirmation emitted.
        if (!$this->testResultsCleaner->isFullyRemoved($message->dataSubjectRawId)) {
            return;
        }

        $this->messageBus->dispatch(FullRemovalConfirmationMessage::fromRequest($message));
    }
}
