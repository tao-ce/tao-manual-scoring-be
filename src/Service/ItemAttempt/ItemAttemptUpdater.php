<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ItemAttempt;

use App\Repository\ItemAttemptRepository;
use App\Service\Task\TaskStatusUpdater;
use Psr\Log\LoggerInterface;

final readonly class ItemAttemptUpdater
{
    public function __construct(
        private ItemAttemptRepository       $itemAttemptRepository,
        private TaskStatusUpdater           $taskStatusUpdater,
        private LoggerInterface             $logger
    ) { }

    public function updatePreviousItemAttemptsToNotCurrent(string $taoDeliveryExecutionId, int $attempt): void
    {
        $previousItemAttempts = $this->itemAttemptRepository->findAllCurrentForPreviousAttempts(
            $taoDeliveryExecutionId,
            $attempt
        );

        if (!$previousItemAttempts->isEmpty()) {
            foreach ($previousItemAttempts as $previousItemAttempt) {
                $this->taskStatusUpdater->updateStatusCancelled(...$previousItemAttempt->getTasks()->getValues());

                $previousItemAttempt->setCurrent(false);
                $this->itemAttemptRepository->persist($previousItemAttempt);
                $this->itemAttemptRepository->flush();

                $this->logger->info(
                    sprintf(
                        'previous ItemAttempt "%s" is set to not current',
                        $previousItemAttempt->getId(),
                    )
                );
            }
        }
    }
}
