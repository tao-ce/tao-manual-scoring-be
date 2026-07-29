<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Exception;

use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\Exception\TestAttemptNotFoundException;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use RuntimeException;
use Throwable;

class LtiTasksCreatorException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        private readonly ?LtiPayloadProcessorErrorCode $ltiPayloadProcessorErrorCode = null
    ) {
        parent::__construct($message, $code, $previous);
    }
    public static function fromGetItemAttemptsFromDeliveryExecutionIds(
        ItemAttemptNotFoundException $itemAttemptNotFoundException
    ): self {
        return new self(
            $itemAttemptNotFoundException->getMessage(),
            $itemAttemptNotFoundException->getCode(),
            $itemAttemptNotFoundException,
            LtiPayloadProcessorErrorCode::deliveryExecutionIdNotFound()
        );
    }

    public static function fromGetItemAttemptsFromDeliveryIdsAndTestTakerIds(
        ItemAttemptNotFoundException $itemAttemptNotFoundException
    ): self {
        return new self(
            $itemAttemptNotFoundException->getMessage(),
            $itemAttemptNotFoundException->getCode(),
            $itemAttemptNotFoundException,
            LtiPayloadProcessorErrorCode::deliveryAndTestTakerIdNotFound()
        );
    }

    public static function fromGetTestAttemptsFromDeliveryExecutionIds(
        TestAttemptNotFoundException $testAttemptNotFoundException
    ): self {
        return new self(
            $testAttemptNotFoundException->getMessage(),
            $testAttemptNotFoundException->getCode(),
            $testAttemptNotFoundException,
            LtiPayloadProcessorErrorCode::deliveryExecutionIdNotFound()
        );
    }

    public static function fromGetTestAttemptsFromDeliveryIdsAndTestTakerIds(
        TestAttemptNotFoundException $testAttemptNotFoundException
    ): self {
        return new self(
            $testAttemptNotFoundException->getMessage(),
            $testAttemptNotFoundException->getCode(),
            $testAttemptNotFoundException,
            LtiPayloadProcessorErrorCode::deliveryAndTestTakerIdNotFound()
        );
    }

    public static function fromItemAttemptsAndTestAttemptsNotFound(): self
    {
        return new self(
            'Item Attempts and Test Attempts not found for either delivery execution ids and tess taker ids with delivery ids',
            0,
            null,
            LtiPayloadProcessorErrorCode::deliveryAndTestTakerIdOrDeliveryExecutionsNotFound()
        );
    }

    public static function fromReviewerWasScorer(string $scorerId): self
    {
        return new self(
            sprintf(
                'User `%s` can not review tasks that he scored',
                $scorerId,
            ),
            0,
            null,
            LtiPayloadProcessorErrorCode::reviewerCannotBeScorer()
        );
    }

    public static function fromScorerNotFound(string $scorerId): self
    {
        return new self(
            sprintf(
                'User `%s` not found as scorer',
                $scorerId,
            ),
            0,
            null,
            LtiPayloadProcessorErrorCode::scorerNotFound()
        );
    }

    public function getLtiPayloadProcessorErrorCode(): ?LtiPayloadProcessorErrorCode
    {
        return $this->ltiPayloadProcessorErrorCode;
    }
}
