<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor\Exception\ValueObject;

use InvalidArgumentException;

final class LtiPayloadProcessorErrorCode
{
    private string $errorCode;
    public const  EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_CODE = 'empty_delivery_ids_and_test_takers';
    public const EMPTY_DELIVERY_IDS_CODE = 'empty_delivery_ids';
    public const EMPTY_TEST_TAKER_IDS_CODE = 'empty_test_takers_ids';
    public const REVIEWER_IS_SCORER = 'reviewer_is_scorer';
    public const SCORER_NOT_FOUND = 'scorer_not_found';
    public const INVALID_SCORING_CATEGORY = 'invalid_scoring_category';
    public const INVALID_CUSTOM_CLAIM_ARGUMENT = 'invalid_custom_claim_argument';
    public const CUSTOM_CLAIM_ARGUMENT_REQUIRED = 'custom_claim_argument_required';

    private function __construct(string $errorCode)
    {
        if ('' === $errorCode) {
            throw new InvalidArgumentException('Error code cannot be empty.');
        }

        $this->errorCode = $errorCode;
    }

    public function asString(): string
    {
        return $this->errorCode;
    }

    public static function fromString(string $errorCode): self
    {
        return new self($errorCode);
    }

    public static function invalidResponseSelection(): self
    {
        return self::fromString('invalid_response_selection');
    }

    public static function invalidRole(): self
    {
        return self::fromString('invalid_role');
    }

    public static function invalidIdentity(): self
    {
        return self::fromString('invalid_identity');
    }

    public static function invalidResponseAssignment(): self
    {
        return self::fromString('invalid_response_assignment');
    }

    public static function deliveryExecutionIdNotFound(): self
    {
        return self::fromString('delivery_execution_id_not_found');
    }

    public static function deliveryAndTestTakerIdNotFound(): self
    {
        return self::fromString('delivery_and_test_taker_id_not_found');
    }

    public static function invalidDeliveryExecutionId(): self
    {
        return self::fromString('invalid_delivery_execution_id');
    }

    public static function invalidDeliveryId(): self
    {
        return self::fromString('invalid_delivery_id');
    }

    public static function invalidTestTakerId(): self
    {
        return self::fromString('invalid_test_taker_id');
    }

    public static function tooManyTasks(): self
    {
        return self::fromString('too_many_tasks');
    }

    public static function emptyDeliveryIdsAndTestTakerIds(): self
    {
        return self::fromString(self::EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_CODE);
    }

    public static function emptyDeliveryIds(): self
    {
        return self::fromString(self::EMPTY_DELIVERY_IDS_CODE);
    }

    public static function emptyTestTakersIds(): self
    {
        return self::fromString(self::EMPTY_TEST_TAKER_IDS_CODE);
    }

    public static function reviewerCannotBeScorer(): self
    {
        return self::fromString(self::REVIEWER_IS_SCORER);
    }

    public static function scorerNotFound(): self
    {
        return self::fromString(self::SCORER_NOT_FOUND);
    }

    public static function invalidScoringCategory(): self
    {
        return self::fromString(self::INVALID_SCORING_CATEGORY);
    }

    public static function invalidCustomClaimArgument(): self
    {
        return self::fromString(self::INVALID_CUSTOM_CLAIM_ARGUMENT);
    }

    public static function customClaimArgumentRequired(): self
    {
        return self::fromString(self::CUSTOM_CLAIM_ARGUMENT_REQUIRED);
    }

    public static function deliveryAndTestTakerIdOrDeliveryExecutionsNotFound(): self
    {
        return self::fromString('delivery_and_test_taker_id_or_delivery_executions_not_found');
    }

    public static function noTasksToPreviewForDeliveryExecutionIds(): self
    {
        return self::fromString('no_tasks_to_preview_delivery_execution_ids');
    }

    public static function noTasksToPreviewForDeliveryAndTestTakerIds(): self
    {
        return self::fromString('no_tasks_to_preview_delivery_and_test_taker_ids');
    }
}
