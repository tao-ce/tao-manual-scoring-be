<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Id\SessionTokenId;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Lti\Payload\Processor\Validator\CustomClaimValidator;

class SessionToken extends AbstractEntity
{
    public const MODE_ALL = 'all';
    public const MODE_TEST = 'test';
    public const MODE_ITEM = 'item';
    private const EXCLUDED_CLAIM_KEYS_NAMES = [
        CustomClaimValidator::DATA_SCORING_STRATEGY,
        CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS,
        'appeal' => CustomClaimValidator::DATA_IS_APPEAL,
        CustomClaimValidator::DATA_EXTERNAL_SESSION_ID,
    ];
    private array $data = [];
    private ?string $userId = null;
    protected ?string $tenantId = null;
    private ?string $scoringStrategy = null;
    private ?array $scoringStrategySettings = null;
    private bool $appeal = false;
    private ?string $externalSessionId = null;
    private bool $isInterrupted = false;
    private ?array $errors = null;

    public function getId(): SessionTokenId
    {
        return $this->sanitizeId(SessionTokenId::class);
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function setUserId(?string $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function getTenantId(): ?string
    {
        return $this->tenantId;
    }

    public function setTenantId(?string $tenantId): self
    {
        $this->tenantId = $tenantId;

        return $this;
    }

    public function getScoringStrategy(): ?string
    {
        return $this->scoringStrategy;
    }

    public function getScoringStrategySettings(): ?array
    {
        return $this->scoringStrategySettings;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getDatum(string $key)
    {
        $data = $this->getData();
        if (!isset($data[$key])) {
            return null;
        }

        return $data[$key];
    }

    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function hasErrors(): bool
    {
        return (null !== $this->errors);
    }

    public function getErrors(): ?array
    {
        if (null === $this->errors) {
            return null;
        }

        return array_map(
            static function (array $error): array {
                /**
                 * @var bool $recoverable
                 * @var string $code
                 * @var string $log
                 * @var array $errorData
                 */
                [$recoverable, $code, $log, $errorData] = $error;

                return [
                    $recoverable,
                    LtiPayloadProcessorErrorCode::fromString($code),
                    $log,
                    $errorData,
                ];
            },
            $this->errors
        );
    }

    public function getError(): ?array
    {
        $errors = $this->getErrors();
        if (empty($errors)) {
            return null;
        }

        return $errors[0];
    }

    public function appendData(array $additionalParameters): self
    {
        $this->data = array_merge($this->data, $additionalParameters);

        return $this;
    }

    public function hydrateFromClaimData(array $additionalParameters): array
    {
        foreach (self::EXCLUDED_CLAIM_KEYS_NAMES as $entityKey => $claimKey) {
            if (isset($additionalParameters[$claimKey])) {
                $key = is_string($entityKey) ? $entityKey : $claimKey;
                $this->$key = $additionalParameters[$claimKey];
                unset($additionalParameters[$claimKey]);
            }
        }

        return $additionalParameters;
    }

    public function appendError(
        bool $recoverable,
        LtiPayloadProcessorErrorCode $errorCode,
        string $log,
        array $errorData = []
    ): self
    {
        $this->errors[] = [
            $recoverable,
            $errorCode->asString(),
            $log,
            $errorData,
        ];

        return $this;
    }
    public function isScoringModeTest(): bool
    {
        $scoringMode = $this->getDatum(CustomClaimValidator::DATA_SCORING_MODE);

        return $scoringMode === self::MODE_TEST;
    }

    public function isScoringModeItem(): bool
    {
        $scoringMode = $this->getDatum(CustomClaimValidator::DATA_SCORING_MODE);

        return $scoringMode === self::MODE_ITEM || $scoringMode === null;
    }

    public function isScoringModeAll(): bool
    {
        $scoringMode = $this->getDatum(CustomClaimValidator::DATA_SCORING_MODE);

        return $scoringMode === self::MODE_ALL;
    }

    public function getScorersToReview(): ?array
    {
        return $this->getDatum(CustomClaimValidator::DATA_SCORERS_TO_REVIEW);
    }

    public function isAppeal(): bool
    {
        return $this->appeal;
    }

    public function isAdministrative(): bool
    {
        return (bool)($this->getDatum(CustomClaimValidator::DATA_IS_ADMINISTRATIVE) ?? false);
    }

    public function isReadOnly(): bool
    {
        return (bool)($this->getDatum(CustomClaimValidator::DATA_IS_READ_ONLY) ?? false);
    }

    public function getExternalSessionId(): ?string
    {
        return $this->externalSessionId;
    }

    public function setExternalSessionId(?string $externalSessionId): void
    {
        $this->externalSessionId = $externalSessionId;
    }

    public function isInterrupted(): bool
    {
        return $this->isInterrupted;
    }

    public function setIsInterrupted(bool $interrupted): self
    {
        $this->isInterrupted = $interrupted;

        return $this;
    }
}
