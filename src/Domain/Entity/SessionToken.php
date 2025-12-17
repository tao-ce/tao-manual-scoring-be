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
    private array $data = [];
    private ?string $userId = null;
    private ?string $tenantId = null;
    private ?string $scoringStrategy = null;
    private ?array $scoringStrategySettings = null;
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

    public function updateScoringStrategy(array $additionalParameters): array
    {
        if (isset($additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY])) {
            $this->scoringStrategy = $additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY];
            unset($additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY]);
        }

        if (isset($additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS])) {
            $this->scoringStrategySettings = $additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS];
            unset($additionalParameters[CustomClaimValidator::DATA_SCORING_STRATEGY_SETTINGS]);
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
}
