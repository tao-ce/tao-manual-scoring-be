<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\TestAttempt;

use App\Repository\TestAttemptRepository;
use App\Service\Task\TaskStatusUpdater;
use Psr\Log\LoggerInterface;

final readonly class TestAttemptUpdater
{
    public function __construct(
        private TestAttemptRepository       $testAttemptRepository,
        private TaskStatusUpdater           $taskStatusUpdater,
        private LoggerInterface             $logger
    ) { }

    public function updatePreviousTestAttemptToNotCurrent(string $taoDeliveryExecutionId, int $attempt): void
    {
        $previousTestAttempts = $this->testAttemptRepository->findAllCurrentForPreviousAttempts(
            $taoDeliveryExecutionId,
            $attempt
        );

        if (!$previousTestAttempts->isEmpty()) {
            foreach ($previousTestAttempts as $previousTestAttempt) {
                $this->taskStatusUpdater->updateStatusCancelled(...$previousTestAttempt->getTasks()->getValues());

                $previousTestAttempt->setCurrent(false);
                $this->testAttemptRepository->persist($previousTestAttempt);
                $this->testAttemptRepository->flush();

                $this->logger->info(
                    sprintf(
                        'previous TestAttempt "%s" is set to not current',
                        $previousTestAttempt->getId(),
                    )
                );
            }
        }
    }
}
