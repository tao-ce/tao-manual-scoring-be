<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Entity\DeliveryExecutionScoring;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class DeliveryExecutionScoringNormalizer implements NormalizerInterface
{

    /** @param DeliveryExecutionScoring $deliveryExecutionScoring */
    public function normalize(
        $deliveryExecutionScoring,
        ?string $format = null,
        array $context = []
    ): array {

        return $this->normalizeForDefaultContext($deliveryExecutionScoring, $context);
    }


    private function normalizeForDefaultContext(DeliveryExecutionScoring $deliveryExecutionScoring, array $context): array
    {
        return [
            'id' => $deliveryExecutionScoring->getId()->asString(),
            'note' => $deliveryExecutionScoring->getNote(),
            'suspicious' => $deliveryExecutionScoring->isSuspicious(),
            'suspiciousNote' => $deliveryExecutionScoring->getSuspiciousNote(),
            'notEnoughBasisForAssessment' => $deliveryExecutionScoring->hasNotEnoughBasisForAssessment(),
            'notEnoughBasisForAssessmentNote' => $deliveryExecutionScoring->getNotEnoughBasisForAssessmentNote(),
            'deliveryExecutionId' => $deliveryExecutionScoring->getTaoDeliveryExecutionId(),
        ];
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof DeliveryExecutionScoring;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            DeliveryExecutionScoring::class => true
        ];
    }
}
