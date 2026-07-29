<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Id\DeliveryExecutionScoringId;
class DeliveryExecutionScoring extends AbstractEntity
{
    public function __construct(
        private readonly string $userId,
        private readonly string $taoDeliveryExecutionId,
        private ?string $note,
        private bool $suspicious = false,
        private ?string $suspiciousNote = null,
        private bool $notEnoughBasisForAssessment = false,
        private ?string $notEnoughBasisForAssessmentNote = null,
        private bool $appeal = false,
    ) { }

    public function getId(): DeliveryExecutionScoringId
    {
        return $this->sanitizeId(DeliveryExecutionScoringId::class);
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getTaoDeliveryExecutionId(): string
    {
        return $this->taoDeliveryExecutionId;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;

        return $this;
    }

    public function isSuspicious(): bool
    {
        return $this->suspicious;
    }

    public function setSuspicious(bool $suspicious): self
    {
        $this->suspicious = $suspicious;

        return $this;
    }

    public function getSuspiciousNote(): ?string
    {
        return $this->suspiciousNote;
    }

    public function setSuspiciousNote(?string $suspiciousNote): self
    {
        $this->suspiciousNote = $suspiciousNote;

        return $this;
    }

    public function hasNotEnoughBasisForAssessment(): bool
    {
        return $this->notEnoughBasisForAssessment;
    }

    public function setNotEnoughBasisForAssessment(bool $notEnoughBasisForAssessment): self
    {
        $this->notEnoughBasisForAssessment = $notEnoughBasisForAssessment;

        return $this;
    }

    public function getNotEnoughBasisForAssessmentNote(): ?string
    {
        return $this->notEnoughBasisForAssessmentNote;
    }

    public function setNotEnoughBasisForAssessmentNote(?string $notEnoughBasisForAssessmentNote): self
    {
        $this->notEnoughBasisForAssessmentNote = $notEnoughBasisForAssessmentNote;

        return $this;
    }

    public function isAppeal(): bool
    {
        return $this->appeal;
    }
}
