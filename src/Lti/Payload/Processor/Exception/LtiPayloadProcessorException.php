<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Payload\Processor\Exception;

use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use InvalidArgumentException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

class LtiPayloadProcessorException extends InvalidArgumentException
{
    private bool $recoverable;
    private LtiPayloadProcessorErrorCode $errorCode;
    private array $errorData;
    public const EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_TEXT = 'Delivery ID(s) and Test Taker ID(s) are empty or not defined.';
    public const EMPTY_DELIVERY_IDS_TEXT = 'Delivery ID(s) is empty or not defined.';
    public const EMPTY_TEST_TAKER_IDS_TEXT = 'Test Taker ID(s) is empty or not defined.';

    public function __construct(string $message, bool $recoverable, LtiPayloadProcessorErrorCode $errorCode, array $data = [])
    {
        $this->recoverable = $recoverable;
        $this->errorCode = $errorCode;
        $this->errorData = $data;

        parent::__construct($message);
    }

    public static function fromEmptyCustomClaim(): self
    {
        return self::invalidResponseSelection(
            sprintf('Empty `%s` claim', LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM)
        );
    }
    public static function fromMissingRequiredParams(array ...$parametersArrays): self
    {
        $messages = [];

        foreach($parametersArrays as $parameters) {
            $messages[] = sprintf('[%s]', implode(',', $parameters));
        }

        $errorMessage = sprintf(
            'Missing parameters, claim requires %s parameters to be present',
            implode(' or ', $messages)
        );

        return self::invalidResponseSelection($errorMessage);
    }
    public static function fromInvalidParameter(string $parameter): self
    {
        return self::invalidResponseSelection(sprintf('Invalid `%s` parameter', $parameter));
    }

    private static function invalidResponseSelection(string $message): self
    {
        return self::unrecoverable($message, LtiPayloadProcessorErrorCode::invalidResponseSelection());
    }

    public static function fromMissingRolesClaim(): self
    {
        return self::invalidRole(sprintf('Missing `%s` claim', LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM));
    }

    public static function fromEmptyRolesClaim(): self
    {
        return self::invalidRole(sprintf('Empty `%s` claim', LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM));
    }

    public static function fromMissingRole(string $role): self
    {
        return self::invalidRole(sprintf('Missing `%s` role', $role));
    }

    private static function invalidRole(string $message): self
    {
        return self::unrecoverable($message, LtiPayloadProcessorErrorCode::invalidRole());
    }

    public static function fromMissingUserIdentity(): self
    {
        return self::invalidIdentity('Missing `sub` claim');
    }

    public static function fromInvalidAudienceClaim(): self
    {
        return self::invalidIdentity('Missing `aud` claim');
    }

    public static function fromInvalidTenant(string $tenantId): self
    {
        return self::invalidIdentity(sprintf('Unknown tenant with id `%s`', $tenantId));
    }

    public static function fromInvalidUser(string $username, string $tenantId): self
    {
        return self::invalidIdentity(
            sprintf('Unknown user with username `%s` and tenant `%s`', $username, $tenantId)
        );
    }

    public static function fromInvalidCustomClaimParameter(string $field, string $type): self
    {
        return new self(
            'Invalid parameter, claim requires [%s] must not be empty and, type [%s].',
            false,
            LtiPayloadProcessorErrorCode::invalidCustomClaimArgument(),
            ['field' => $field, 'type' => $type]
        );
    }

    public static function fromCustomClaimParameterRequired(string $field): self
    {
        return new self(
            'Missing parameter, claim requires [%s] parameter to be present.',
            false,
            LtiPayloadProcessorErrorCode::customClaimArgumentRequired(),
            ['field' => $field]
        );
    }

    public static function fromExistingNonLtiUser(string $username, string $tenantId): self
    {
        return self::invalidIdentity(
            sprintf('There is already a non LTI user with username `%s` and tenant `%s`', $username, $tenantId)
        );
    }

    public static function fromEmptyDeliveryIdsAndTestTakerIds(): self
    {
        return self::unrecoverable(
            self::EMPTY_DELIVERY_IDS_AND_TEST_TAKER_IDS_TEXT,
            LtiPayloadProcessorErrorCode::emptyDeliveryIdsAndTestTakerIds()
        );
    }

    public static function fromEmptyDeliveryIds(): self
    {
        return self::unrecoverable(
            self::EMPTY_DELIVERY_IDS_TEXT,
            LtiPayloadProcessorErrorCode::emptyDeliveryIds()
        );
    }

    public static function fromEmptyTestTakerIds(): self
    {
        return self::unrecoverable(
            self::EMPTY_TEST_TAKER_IDS_TEXT,
            LtiPayloadProcessorErrorCode::emptyTestTakersIds()
        );
    }

    private static function invalidIdentity(string $message): self
    {
        return self::unrecoverable($message, LtiPayloadProcessorErrorCode::invalidIdentity());
    }

    private static function unrecoverable(string $message, LtiPayloadProcessorErrorCode $errorCode): self
    {
        return new self($message, false, $errorCode);
    }

    public static function fromMissingTasks(): self
    {
        return self::invalidResponseAssignment();
    }

    public static function fromDeliveryExecutionIdNotFound($data = []): self
    {
        return self::deliveryExecutionIdNotFound($data);
    }

    public static function fromInvalidDeliveryExecutionId($data = []): self
    {
        return self::invalidDeliveryExecutionId($data);
    }

    public static function fromInvalidDeliveryId($data = []): self
    {
        return self::invalidDeliveryId($data);
    }

    public static function fromInvalidTestTakerId($data = []): self
    {
        return self::invalidTestTakerId($data);
    }

    public static function invalidScoringCategory(array $data = []): self
    {
        return self::unrecoverable(
            'Invalid scoring category',
            LtiPayloadProcessorErrorCode::invalidScoringCategory(),
            $data,
        );
    }

    public static function fromDeliveryAndTestTakerIdNotFound($data = []): self
    {
        return self::deliveryAndTestTakerIdNotFound($data);
    }

    public static function fromTooManyTasks($data = []): self
    {
        return self::recoverable(
            'There are too many tasks in the request',
            LtiPayloadProcessorErrorCode::tooManyTasks(),
            $data,
        );
    }

    private static function invalidResponseAssignment(): self
    {
        return self::recoverable('No tasks to be assigned', LtiPayloadProcessorErrorCode::invalidResponseAssignment());
    }

    private static function deliveryExecutionIdNotFound(array $data = []): self
    {
        return self::recoverable(
            'Delivery execution not found',
            LtiPayloadProcessorErrorCode::deliveryExecutionIdNotFound(),
            $data,
        );
    }

    private static function deliveryAndTestTakerIdNotFound(array $data = []): self
    {
        return self::recoverable(
            'Delivery and test taker not found',
            LtiPayloadProcessorErrorCode::deliveryAndTestTakerIdNotFound(),
            $data,
        );
    }
    private static function invalidDeliveryExecutionId(array $data = []): self
    {
        return self::recoverable(
            'Invalid delivery execution id',
            LtiPayloadProcessorErrorCode::invalidDeliveryExecutionId(),
            $data,
        );
    }

    private static function invalidDeliveryId(array $data = []): self
    {
        return self::recoverable(
            'Invalid delivery id',
            LtiPayloadProcessorErrorCode::invalidDeliveryId(),
            $data,
        );
    }

    private static function invalidTestTakerId(array $data = []): self
    {
        return self::recoverable(
            'Invalid test taker id',
            LtiPayloadProcessorErrorCode::invalidTestTakerId(),
            $data,
        );
    }

    public static function fromNoTasksForDeliveryExecutionIds(array $data = []): self
    {
        return self::recoverable(
            'No tasks to preview for delivery execution ids',
            LtiPayloadProcessorErrorCode::noTasksToPreviewForDeliveryExecutionIds(),
            $data,
        );
    }

    public static function fromNoTasksForDeliveryAndTestTakerIds(array $data = []): self
    {
        return self::recoverable(
            'No tasks to preview for delivery and test taker ids',
            LtiPayloadProcessorErrorCode::noTasksToPreviewForDeliveryAndTestTakerIds(),
            $data,
        );
    }

    private static function recoverable(string $message, LtiPayloadProcessorErrorCode $errorCode, array $data = []): self
    {
        return new self($message, true, $errorCode, $data);
    }

    public function isRecoverable(): bool
    {
        return $this->recoverable;
    }

    public function getErrorCode(): LtiPayloadProcessorErrorCode
    {
        return $this->errorCode;
    }

    public function getErrorData(): array
    {
        return $this->errorData;
    }
}
