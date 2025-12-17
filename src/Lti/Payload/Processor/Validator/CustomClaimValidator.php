<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor\Validator;

use App\Domain\Collection\ItemCollection;
use App\Lti\Payload\Dto\LtiPayloadErrorDto;
use App\Lti\Payload\Processor\Exception\LtiPayloadProcessorException;
use App\Repository\ItemAttemptRepository;
use App\Repository\ItemRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;

readonly class CustomClaimValidator
{
    private const DEFAULT_ALLOWED_MAXIMUM_NUMBER_OF_TASKS = 10000;
    private const DATA_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';
    private const SETTING_IS_REVIEW = 'isReview';
    private const DATA_DELIVERY_IDS = 'deliveryIds';
    private const DATA_TEST_TAKER_IDS = 'testTakerIds';
    private const DATA_PRESENTATION_ORDER = 'presentationOrder';
    private const LIST_PRESENTATION_ORDER = ['item', 'delivery', 'title'];
    private const DATA_UNSCORED_FIRST = 'unscoredFirst';
    private const LIST_UNSCORED_FIRST = ['true', 'false', true, false];
    private const DATA_BREADCRUMBS = 'breadcrumbs';
    private const KEY_BREADCRUMB_LABEL = 'label';
    private const KEY_BREADCRUMB_HREF = 'href';
    private const DATA_TEST_TAKER_NAME = 'testTakerName';
    private const DATA_HIDE_NOTE_BOX = 'hideNoteBox';
    private const TRIM_FUNCTION_NAME = 'trim';
    public const DATA_SCORING_CATEGORY = 'scoringCategory';
    public const DATA_UNSCORED_ONLY = 'unscoredOnly';
    public const DATA_SCORING_LIMIT = 'scoringLimit';
    public const DATA_SCORING_STRATEGY = 'scoringStrategy';
    public const DATA_SCORING_STRATEGY_SETTINGS = 'scoringStrategySettings';

    public function __construct(
        private ItemRepository $itemRepository,
        private ItemAttemptRepository $itemAttemptRepository,
        private int $allowedMaximumNumberOfTasks = self::DEFAULT_ALLOWED_MAXIMUM_NUMBER_OF_TASKS
    ) {
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function validate(array $customClaim): void
    {
        if ($this->isMissingRequiredParams($customClaim)) {
            throw LtiPayloadProcessorException::fromMissingRequiredParams(
                [self::DATA_DELIVERY_EXECUTION_IDS],
                [self::DATA_DELIVERY_IDS, self::DATA_TEST_TAKER_IDS]
            );
        }

        if ($emptyItems = $this->areEmptyItemsForDeliveryIdsOrTestTakerIds($customClaim)) {
            if ($emptyItems[self::DATA_DELIVERY_IDS] && $emptyItems[self::DATA_TEST_TAKER_IDS]) {
                throw LtiPayloadProcessorException::fromEmptyDeliveryIdsAndTestTakerIds();
            }

            if ($emptyItems[self::DATA_DELIVERY_IDS]) {
                throw LtiPayloadProcessorException::fromEmptyDeliveryIds();
            }

            if ($emptyItems[self::DATA_TEST_TAKER_IDS]) {
                throw LtiPayloadProcessorException::fromEmptyTestTakerIds();
            }
        }

        $deliveryErrorDto = $this->validateInvalidDeliveryExecutionIds($customClaim);
        if (null !== $deliveryErrorDto) {
            throw LtiPayloadProcessorException::fromInvalidDeliveryExecutionId($deliveryErrorDto->getErrorData());
        }

        if ($this->hasInvalidIsReview($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::SETTING_IS_REVIEW);
        }

        $deliveryErrorDto = $this->validateInvalidDeliveryIds($customClaim);
        if (null !== $deliveryErrorDto) {
            throw LtiPayloadProcessorException::fromInvalidDeliveryId($deliveryErrorDto->getErrorData());
        }

        $deliveryErrorDto = $this->validateInvalidTestTakerIds($customClaim);
        if (null !== $deliveryErrorDto) {
            throw LtiPayloadProcessorException::fromInvalidTestTakerId($deliveryErrorDto->getErrorData());
        }

        if ($this->hasInvalidPresentationOrder($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_PRESENTATION_ORDER);
        }

        if ($this->hasInvalidUnscoredFirst($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_UNSCORED_FIRST);
        }

        if ($this->hasInvalidBreadcrumbs($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_BREADCRUMBS);
        }

        if ($this->hasInvalidTestTakerName($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_TEST_TAKER_NAME);
        }

        if ($this->hasInvalidHideNoteBox($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_HIDE_NOTE_BOX);
        }

        if ($this->hasInvalidUnscoredOnly($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_UNSCORED_ONLY);
        }

        if ($this->hasInvalidScoringLimit($customClaim)) {
            throw LtiPayloadProcessorException::fromInvalidParameter(self::DATA_SCORING_LIMIT);
        }

        $this->validateScoringStrategyClaims($customClaim);

        $deliveryErrorDto = $this->validateNotFoundDeliveryExecutionIds($customClaim);

        if (null !== $deliveryErrorDto) {
            throw LtiPayloadProcessorException::fromDeliveryExecutionIdNotFound($deliveryErrorDto->getErrorData());
        }

        $deliveryErrorDto = $this->validateNotFoundDeliveryAndTestTakerIds($customClaim);

        if (null !== $deliveryErrorDto) {
            throw LtiPayloadProcessorException::fromDeliveryAndTestTakerIdNotFound($deliveryErrorDto->getErrorData());
        }

        if (isset($customClaim[self::DATA_SCORING_CATEGORY])) {
            $this->validateScoringCategoryClaims($customClaim);
        }

        if (is_int($this->allowedMaximumNumberOfTasks)) {
            $deliveryErrorDto = $this->validateTooManyTasksFromDeliveryExecutionIds($customClaim, $this->allowedMaximumNumberOfTasks);
            if (null !== $deliveryErrorDto) {
                throw LtiPayloadProcessorException::fromTooManyTasks($deliveryErrorDto->getErrorData());
            }

            $deliveryErrorDto = $this->validateTooManyTasksFromDeliveryAndTestTakerIds($customClaim, $this->allowedMaximumNumberOfTasks);
            if (null !== $deliveryErrorDto) {
                throw LtiPayloadProcessorException::fromTooManyTasks($deliveryErrorDto->getErrorData());
            }
        }
    }

    private function isMissingRequiredParams(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_DELIVERY_EXECUTION_IDS])
            && (!isset($customClaim[self::DATA_DELIVERY_IDS]) || !isset($customClaim[self::DATA_TEST_TAKER_IDS]))
        ) {
            return true;
        }

        return false;
    }

    private function hasInvalidPresentationOrder(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_PRESENTATION_ORDER])) {
            return false;
        }

        return !in_array(
            $customClaim[self::DATA_PRESENTATION_ORDER],
            self::LIST_PRESENTATION_ORDER
        );
    }

    private function hasInvalidUnscoredFirst(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_UNSCORED_FIRST])) {
            return false;
        }

        return !in_array(
            $customClaim[self::DATA_UNSCORED_FIRST],
            self::LIST_UNSCORED_FIRST
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function validateNotFoundDeliveryExecutionIds(array $customClaim): LtiPayloadErrorDto|null
    {
        if (isset($customClaim[self::DATA_DELIVERY_EXECUTION_IDS])) {
            $deliveryExecutionIds = $customClaim[self::DATA_DELIVERY_EXECUTION_IDS];

            if (!$this->itemAttemptRepository->hasItemAttemptsForDeliveryExecutionIds($deliveryExecutionIds)) {
                return new LtiPayloadErrorDto(['ids' => $deliveryExecutionIds]);
            }
        }

        return null;
    }

    private function validateInvalidDeliveryExecutionIds(array $customClaim): LtiPayloadErrorDto|null
    {
        if (isset($customClaim[self::DATA_DELIVERY_EXECUTION_IDS])) {
            $deliveryExecutionIds = $customClaim[self::DATA_DELIVERY_EXECUTION_IDS];
            if (!is_array($deliveryExecutionIds) || empty($deliveryExecutionIds)) {
                return new LtiPayloadErrorDto(['ids' => $deliveryExecutionIds]);
            }
        }

        return null;
    }

    private function areEmptyItemsForDeliveryIdsOrTestTakerIds(array $customClaim): array
    {
        if (isset($customClaim[self::DATA_DELIVERY_EXECUTION_IDS])) {
            return [];
        }

        $customClaim[self::DATA_DELIVERY_IDS] = $this->hasEmptyValues($customClaim[self::DATA_DELIVERY_IDS] ?? []);
        $customClaim[self::DATA_TEST_TAKER_IDS] = $this->hasEmptyValues($customClaim[self::DATA_TEST_TAKER_IDS] ?? []);

        return $customClaim;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function validateInvalidDeliveryIds(array $customClaim): LtiPayloadErrorDto|null
    {
        if (isset($customClaim[self::DATA_DELIVERY_IDS])) {
            $deliveryIds = is_array($customClaim[self::DATA_DELIVERY_IDS]) ? $customClaim[self::DATA_DELIVERY_IDS] : [];
            if ($this->areAllDeliveryIdsNotFound($deliveryIds)) {
                return new LtiPayloadErrorDto(['ids' => $deliveryIds]);
            }

            $errorData = ['ids' => $deliveryIds];
            foreach ($deliveryIds as $deliveryId) {
                if (!is_scalar($deliveryId) || empty($deliveryId)) {
                    return new LtiPayloadErrorDto($errorData);
                }
            }

            if ($deliveryIdsNotFound = $this->getDeliveryIdsNotFoundDiff($deliveryIds)) {
                return new LtiPayloadErrorDto(['ids' => $deliveryIdsNotFound]);
            }
        }

        return null;
    }

    private function validateInvalidTestTakerIds(array $customClaim): LtiPayloadErrorDto|null
    {
        if (isset($customClaim[self::DATA_TEST_TAKER_IDS])) {
            $testTakerIds = $customClaim[self::DATA_TEST_TAKER_IDS];
            if ($this->areAllTestTakerNotFound($testTakerIds)) {
                return new LtiPayloadErrorDto(['ids' => $testTakerIds]);
            }
        }

        return null;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function validateNotFoundDeliveryAndTestTakerIds(array $customClaim): LtiPayloadErrorDto|null
    {
        if (isset($customClaim[self::DATA_DELIVERY_IDS]) && isset($customClaim[self::DATA_TEST_TAKER_IDS])) {
            $deliveryIds = $customClaim[self::DATA_DELIVERY_IDS];
            $testTakerIds = $customClaim[self::DATA_TEST_TAKER_IDS];

            if (!$this->itemAttemptRepository->hasItemAttemptsForDeliveryIdsAndTestTakerIds($deliveryIds, $testTakerIds)) {
                return new LtiPayloadErrorDto([
                    'ids' => $deliveryIds,
                    'testTakerIds' => $testTakerIds
                ]);
            }
        }

        return null;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function validateTooManyTasksFromDeliveryExecutionIds(array $customClaim, int $allowedMaximumNumberOfTasks): ?LtiPayloadErrorDto
    {
        if (isset($customClaim[self::DATA_DELIVERY_EXECUTION_IDS])) {
            $deliveryExecutionIds = $customClaim[self::DATA_DELIVERY_EXECUTION_IDS];
            $numberOfTasks = $this->itemAttemptRepository->countItemAttemptsForDeliveryExecutionIds($deliveryExecutionIds);

            if ($numberOfTasks > $allowedMaximumNumberOfTasks) {
                return new LtiPayloadErrorDto([
                    'deliveryExecutionIds' => $deliveryExecutionIds,
                    'numberOfTasks' => $numberOfTasks,
                    'allowedMaximumNumberOfTasks' => $allowedMaximumNumberOfTasks
                ]);
            }
        }

        return null;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    private function validateTooManyTasksFromDeliveryAndTestTakerIds(array $customClaim, int $allowedMaximumNumberOfTasks): ?LtiPayloadErrorDto
    {
        if (isset($customClaim[self::DATA_DELIVERY_IDS]) && isset($customClaim[self::DATA_TEST_TAKER_IDS])) {
            $deliveryIds = $customClaim[self::DATA_DELIVERY_IDS];
            $testTakerIds = $customClaim[self::DATA_TEST_TAKER_IDS];
            $numberOfTasks = $this->itemAttemptRepository->countItemAttemptsForDeliveryIdsAndTestTakerIds($deliveryIds, $testTakerIds);

            if ($numberOfTasks > $allowedMaximumNumberOfTasks) {
                return new LtiPayloadErrorDto([
                    'deliveryIds' => $deliveryIds,
                    'testTakerIds' => $testTakerIds,
                    'numberOfTasks' => $numberOfTasks,
                    'allowedMaximumNumberOfTasks' => $allowedMaximumNumberOfTasks
                ]);
            }
        }

        return null;
    }

    private function hasInvalidIsReview(array $customClaim): bool
    {
        if (!isset($customClaim[self::SETTING_IS_REVIEW])) {
            return false;
        }

        return !is_bool($customClaim[self::SETTING_IS_REVIEW]);
    }

    private function hasInvalidBreadcrumbs(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_BREADCRUMBS])) {
            return false;
        }

        if (!is_array($customClaim[self::DATA_BREADCRUMBS]) || empty($customClaim[self::DATA_BREADCRUMBS])) {
            return true;
        }

        foreach($customClaim[self::DATA_BREADCRUMBS] as $breadcrumb) {
            if (!is_array($breadcrumb) || empty($breadcrumb)) {
                return true;
            }

            if (!isset($breadcrumb[self::KEY_BREADCRUMB_LABEL])
                || (!is_string($breadcrumb[self::KEY_BREADCRUMB_LABEL]) && !is_int($breadcrumb[self::KEY_BREADCRUMB_LABEL]))
                || empty(trim((string)$breadcrumb[self::KEY_BREADCRUMB_LABEL]))
            ) {
                return true;
            }

            if (isset($breadcrumb[self::KEY_BREADCRUMB_HREF])
                && (!is_string($breadcrumb[self::KEY_BREADCRUMB_HREF])
                || empty(trim($breadcrumb[self::KEY_BREADCRUMB_HREF])))
            ) {
                return true;
            }
        }

        return false;
    }

    private function hasInvalidTestTakerName(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_TEST_TAKER_NAME]) || $customClaim[self::DATA_TEST_TAKER_NAME] == "") {
            return false;
        }

        return (!is_string($customClaim[self::DATA_TEST_TAKER_NAME]) && !is_int($customClaim[self::DATA_TEST_TAKER_NAME]))
            || empty(trim((string)$customClaim[self::DATA_TEST_TAKER_NAME]));
    }

    private function hasInvalidHideNoteBox(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_HIDE_NOTE_BOX])) {
            return false;
        }

        return !is_bool($customClaim[self::DATA_HIDE_NOTE_BOX]);
    }

    public function validateScoringStrategyClaims(array $customClaim): void
    {
        $this->validateScoringStrategy($customClaim);
        $this->validateScoringStrategySettings($customClaim);
    }

    private function validateScoringStrategy(array $customClaim): void
    {
        if (!isset($customClaim[self::DATA_SCORING_STRATEGY])) {
            return;
        }

        if (!is_string($customClaim[self::DATA_SCORING_STRATEGY]) || empty(trim($customClaim[self::DATA_SCORING_STRATEGY]))) {
            throw LtiPayloadProcessorException::fromInvalidCustomClaimParameter(self::DATA_SCORING_STRATEGY, 'String');
        }

        if (!isset($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS])) {
            throw LtiPayloadProcessorException::fromCustomClaimParameterRequired(self::DATA_SCORING_STRATEGY_SETTINGS);
        }
    }


    private function validateScoringStrategySettings(array $customClaim): void
    {
        if (!isset($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS])) {
            return;
        }

        if (!is_array($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS]) || empty($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS])) {
            throw LtiPayloadProcessorException::fromInvalidCustomClaimParameter(self::DATA_SCORING_STRATEGY_SETTINGS, 'Array');
        }

        if (!isset($customClaim[self::DATA_SCORING_STRATEGY])) {
            throw LtiPayloadProcessorException::fromCustomClaimParameterRequired(self::DATA_SCORING_STRATEGY);
        }
    }

    private function hasInvalidScoreStrategySettings(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS])) {
            return false;
        }

        return !is_array($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS]) || empty($customClaim[self::DATA_SCORING_STRATEGY_SETTINGS]);
    }

    private function hasEmptyValues(array $arrayItems = []): bool
    {
        if (empty($arrayItems)) {
            return true;
        }

        return (bool)array_values(array_filter(array_map(self::TRIM_FUNCTION_NAME, $arrayItems), function ($item) {
            return empty($item);
        }));
    }

    /**
     * @param array $currentDeliveryIds
     * @return array
     */
    private function getDeliveryIdsNotFoundDiff(array $currentDeliveryIds): array
    {
        $deliveryIds = $this->itemRepository->findAllByTaoDeliveryIds($currentDeliveryIds);

        return $this->getDeliveryIdsNotFound($currentDeliveryIds, $deliveryIds);
    }

    /**
     * @param array $currentDeliveryIds
     * @return bool
     */
    private function areAllDeliveryIdsNotFound(array $currentDeliveryIds): bool
    {
        $deliveryIds = $this->itemRepository->findAllByTaoDeliveryIds($currentDeliveryIds);
        $deliveryIdsNotFound = $this->getDeliveryIdsNotFound($currentDeliveryIds, $deliveryIds);

        return count($deliveryIdsNotFound) === count($currentDeliveryIds);
    }

    /**
     * @param array $currentDeliveryIds
     * @param ItemCollection $deliveryIds
     * @return array
     */
    private function getDeliveryIdsNotFound(array $currentDeliveryIds, ItemCollection $deliveryIds): array
    {
        return array_values(array_diff($currentDeliveryIds, $deliveryIds->getTaoDeliveryIds()));
    }

    /**
     * @param array $currentTestTakerIds
     * @return bool
     */
    private function areAllTestTakerNotFound(array $currentTestTakerIds): bool
    {
        $itemAttemptCollection = $this->itemAttemptRepository->findAllByTaoTestTakerIds($currentTestTakerIds);
        $testTakerNotFound = array_values(array_diff($currentTestTakerIds, $itemAttemptCollection->getTestTakerIds()));

        return count($testTakerNotFound) === count($currentTestTakerIds);
    }

    public function validateScoringCategoryClaims(array $customClaim): void
    {
        if (!is_string($customClaim[self::DATA_SCORING_CATEGORY])) {
            throw LtiPayloadProcessorException::invalidScoringCategory($customClaim);
        }

        if (empty(call_user_func(self::TRIM_FUNCTION_NAME, $customClaim[self::DATA_SCORING_CATEGORY]))) {
            throw LtiPayloadProcessorException::invalidScoringCategory($customClaim);
        }
    }

    public function hasInvalidUnscoredOnly(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_UNSCORED_ONLY])) {
            return false;
        }

        return !is_bool($customClaim[self::DATA_UNSCORED_ONLY]);
    }

    public function hasInvalidScoringLimit(array $customClaim): bool
    {
        if (!isset($customClaim[self::DATA_SCORING_LIMIT])) {
            return false;
        }

        return !is_int($customClaim[self::DATA_SCORING_LIMIT]);
    }
}
