<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Service;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\SessionToken;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\TaskType;
use App\Lti\Exception\LtiTasksCreatorException;
use App\Repository\ItemAttemptRepository;
use App\Repository\TaskRepository;

class LtiTasksCreator
{
    private const DATA_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';
    private const DATA_IS_REVIEW = 'isReview';
    private const DATA_DELIVERY_IDS = 'deliveryIds';
    private const DATA_TEST_TAKER_IDS = 'testTakerIds';
    public const DATA_SCORING_CATEGORY = 'scoringCategory';
    public function __construct(
        private ItemAttemptRepository $itemAttemptRepository,
        private TaskRepository $taskRepository,
    ) { }

    public function createFromSessionToken(SessionToken $session): CreateLtiTasksCommand
    {
        $isReview = $session->getDatum(self::DATA_IS_REVIEW) ?? false;

        $itemAttempts = $this->getItemAttempts($session);

        if ($isReview) {
            $this->validateIfCanBeReviewer($session, $itemAttempts);
        }

        return new CreateLtiTasksCommand(
            $session->getTenantId(),
            $session->getId(),
            $isReview,
            $itemAttempts->getItemAttemptIds()
        );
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

    private function validateIfCanBeReviewer(SessionToken $sessionToken, ItemAttemptCollection $itemAttemptCollection): void
    {
        if (0 !== $this->taskRepository->countAllByItemAttemptsAndUserIdAndTaskType(
            $itemAttemptCollection,
            $sessionToken->getUserId(),
            TaskType::scoring())
        ) {
            throw LtiTasksCreatorException::fromReviewerWasScorer($sessionToken->getUserId());
        }
    }
}
