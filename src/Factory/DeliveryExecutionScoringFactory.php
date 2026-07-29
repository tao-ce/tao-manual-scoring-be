<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecutionScoring;

readonly class DeliveryExecutionScoringFactory
{
    public function create(
        string $userId,
        string $deliveryExecutionId,
        ?string $note,
        bool $suspicious,
        ?string $suspiciousNote,
        bool $notEnoughBasisForAssessment,
        ?string $notEnoughBasisForAssessmentNote,
        bool $appeal
    ): DeliveryExecutionScoring {
        return new DeliveryExecutionScoring(
            $userId,
            $deliveryExecutionId,
            $note,
            $suspicious,
            $suspiciousNote,
            $notEnoughBasisForAssessment,
            $notEnoughBasisForAssessmentNote,
            $appeal
        );
    }
}
