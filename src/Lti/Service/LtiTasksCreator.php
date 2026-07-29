<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Service;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\SessionToken;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\Exception\TestAttemptNotFoundException;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\TaskType;
use App\Lti\Exception\LtiTasksCreatorException;
use App\Repository\ItemAttemptRepository;
use App\Repository\TaskRepository;
use App\Repository\TestAttemptRepository;

class LtiTasksCreator
{
    private const DATA_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';
    private const DATA_IS_REVIEW = 'isReview';
    private const DATA_IS_READ_ONLY = 'isReadOnly';
    private const DATA_DELIVERY_IDS = 'deliveryIds';
    private const DATA_TEST_TAKER_IDS = 'testTakerIds';
    public const DATA_SCORING_CATEGORY = 'scoringCategory';
    public const DATA_SCORERS_TO_REVIEW = 'scorersToReview';
    public function __construct(
        private readonly ItemAttemptRepository $itemAttemptRepository,
        private readonly TestAttemptRepository $testAttemptRepository,
        private readonly TaskRepository $taskRepository,
    ) { }

    public function createFromSessionToken(SessionToken $session): CreateLtiTasksCommand
    {
        $isReview = $session->getDatum(self::DATA_IS_REVIEW) ?? false;
        $isReadOnly = $session->getDatum(self::DATA_IS_READ_ONLY) ?? false;
        $scorersToReview = $isReview ? $session->getDatum(self::DATA_SCORERS_TO_REVIEW) ?? null : null;

        $command = new CreateLtiTasksCommand(
            $session->getTenantId(),
            $session->getId(),
            $isReview,
            $scorersToReview
        );

        if ($session->isScoringModeTest() || $session->isScoringModeAll()) {
            try {
                $testAttempts = $this->getTestAttempts($session);

                if ($isReview) {
                    $this->validateIfCanBeReviewerOfTestAttempts($testAttempts, $session, $scorersToReview);
                }

                $command->setTestAttemptIds($testAttempts->getTestAttemptIds());
            } catch (LtiTasksCreatorException $ltiCreatorException) {
                //suppressing error to allow second mode to try
                if (!$session->isScoringModeAll()) {
                    throw $ltiCreatorException;
                }
            }
        }

        if ($session->isScoringModeItem() || $session->isScoringModeAll()) {
            try {
                $itemAttempts = $this->getItemAttempts($session);

                if ($isReview) {
                    $this->validateIfCanBeReviewerOfItemAttempts($itemAttempts, $session, $scorersToReview, $isReadOnly);
                }

                $command->setItemAttemptIds($itemAttempts->getItemAttemptIds());
            } catch (LtiTasksCreatorException $ltiCreatorException) {
                //suppressing error because maybe previous mode was successful
                if (!$session->isScoringModeAll()) {
                    throw $ltiCreatorException;
                }
            }
        }

        //if both modes were unsuccessful we throw
        if ($session->isScoringModeAll() && empty($command->getTestAttemptIds()) && empty($command->getItemAttemptIds())) {
            throw LtiTasksCreatorException::fromItemAttemptsAndTestAttemptsNotFound();
        }

        return $command;
    }

    private function getItemAttempts(
        SessionToken $session
    ): ItemAttemptCollection
    {
        $deliveryExecutionIds = $session->getDatum(self::DATA_DELIVERY_EXECUTION_IDS);
        $scoringCategory = $session->getDatum(self::DATA_SCORING_CATEGORY);

        if (null === $deliveryExecutionIds){
            $testTakerIds = (array) $session->getDatum(self::DATA_TEST_TAKER_IDS) ?? [];
            $taoDeliveryIds = (array) $session->getDatum(self::DATA_DELIVERY_IDS) ?? [];

            return $this->getItemAttemptsFromDeliveryAndTestTakerIds(
                $taoDeliveryIds,
                $testTakerIds,
                $session->getTenantId(),
                $scoringCategory
            );
        }

        return $this->getItemAttemptsFromDeliveryExecutionIds(
            $deliveryExecutionIds,
            $session->getTenantId(),
            $scoringCategory
        );
    }

    private function getTestAttempts(
        SessionToken $session
    ): TestAttemptCollection
    {
        $deliveryExecutionIds = $session->getDatum(self::DATA_DELIVERY_EXECUTION_IDS);

        if (null === $deliveryExecutionIds){
            $testTakerIds = (array) $session->getDatum(self::DATA_TEST_TAKER_IDS) ?? [];
            $taoDeliveryIds = (array) $session->getDatum(self::DATA_DELIVERY_IDS) ?? [];

            return $this->getTestAttemptsFromDeliveryAndTestTakerIds(
                $taoDeliveryIds,
                $testTakerIds,
                $session->getTenantId()
            );
        }

        return $this->getTestAttemptsFromDeliveryExecutionIds(
            $deliveryExecutionIds,
            $session->getTenantId()
        );
    }

    private function getItemAttemptsFromDeliveryAndTestTakerIds(
        array $deliveryIds,
        array $testTakerIds,
        string $tenantId,
        ?string $scoringCategory = null
    ): ItemAttemptCollection {
        try {
            return $this->itemAttemptRepository
                ->findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant(
                    $deliveryIds,
                    $testTakerIds,
                    $tenantId,
                    $scoringCategory
                );
        } catch (ItemAttemptNotFoundException $itemAttemptNotFoundException) {
            throw LtiTasksCreatorException::fromGetItemAttemptsFromDeliveryIdsAndTestTakerIds($itemAttemptNotFoundException);
        }
    }

    private function getTestAttemptsFromDeliveryAndTestTakerIds(
        array $deliveryIds,
        array $testTakerIds,
        string $tenantId
    ): TestAttemptCollection {
        try {
            return $this->testAttemptRepository
                ->findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant(
                    $deliveryIds,
                    $testTakerIds,
                    $tenantId
                );
        } catch (TestAttemptNotFoundException $testAttemptNotFoundException) {
            throw LtiTasksCreatorException::fromGetTestAttemptsFromDeliveryIdsAndTestTakerIds($testAttemptNotFoundException);
        }
    }

    private function getItemAttemptsFromDeliveryExecutionIds(
        array $deliveryExecutionIds,
        string $tenantId,
        ?string $scoringCategory = null
    ): ItemAttemptCollection {
        try {
            return $this->itemAttemptRepository
                ->findAllByTaoDeliveryExecutionIdsAndTenant(
                    $deliveryExecutionIds,
                    $tenantId,
                    $scoringCategory
                );
        } catch (ItemAttemptNotFoundException $itemAttemptNotFoundException) {
            throw LtiTasksCreatorException::fromGetItemAttemptsFromDeliveryExecutionIds($itemAttemptNotFoundException);
        }
    }

    private function getTestAttemptsFromDeliveryExecutionIds(
        array $deliveryExecutionIds,
        string $tenantId
    ): TestAttemptCollection {
        try {
            return $this->testAttemptRepository
                ->findAllByTaoDeliveryExecutionIdsAndTenant(
                    $deliveryExecutionIds,
                    $tenantId
                );
        } catch (TestAttemptNotFoundException $testAttemptNotFoundException) {
            throw LtiTasksCreatorException::fromGetTestAttemptsFromDeliveryExecutionIds($testAttemptNotFoundException);
        }
    }

    private function validateIfCanBeReviewerOfItemAttempts(
        ItemAttemptCollection $itemAttemptCollection,
        SessionToken $session,
        ?array $scorersToReview = null,
        bool $isReadOnly = false
    ): void
    {
        foreach ($scorersToReview ?? [] as $scorer) {
            if (0 === $this->taskRepository->countAllByItemAttemptsAndUserIdAndTaskType(
                    $itemAttemptCollection,
                    $scorer,
                    TaskType::scoring(),
                    $isReadOnly
                )
            ) {
                throw LtiTasksCreatorException::fromScorerNotFound($scorer);
            }

            if ($session->getUserId() === $scorer && !$session->isAdministrative() && !$session->isAppeal()) {
                throw LtiTasksCreatorException::fromReviewerWasScorer($session->getUserId());
            }
        }

        if (empty($scorersToReview)) {
            if (0 !== $this->taskRepository->countAllByItemAttemptsAndUserIdAndTaskType(
                    $itemAttemptCollection,
                    $session->getUserId(),
                    TaskType::scoring(),
                    $isReadOnly
                )
            ) {
                throw LtiTasksCreatorException::fromReviewerWasScorer($session->getUserId());
            }
        }
    }

    private function validateIfCanBeReviewerOfTestAttempts(
        TestAttemptCollection $testAttemptCollection,
        SessionToken $session,
        ?array $scorersToReview = null
    ): void {
        foreach ($scorersToReview ?? [] as $scorer) {
            if (0 === $this->taskRepository->countAllByTestAttemptsAndUserIdAndTaskType(
                    $testAttemptCollection,
                    $scorer,
                    TaskType::scoring())
            ) {
                throw LtiTasksCreatorException::fromScorerNotFound($scorer);
            }

            if ($session->getUserId() === $scorer && !$session->isAdministrative() && !$session->isAppeal()) {
                throw LtiTasksCreatorException::fromReviewerWasScorer($session->getUserId());
            }
        }

        if (empty($scorersToReview)) {
            if (0 !== $this->taskRepository->countAllByTestAttemptsAndUserIdAndTaskType(
                    $testAttemptCollection,
                    $session->getUserId(),
                    TaskType::scoring())
            ) {
                throw LtiTasksCreatorException::fromReviewerWasScorer($session->getUserId());
            }
        }
    }
}
