<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Repository\DeliveryExecutionScoringRepository;
use Exception;
use Psr\Log\LoggerInterface;

readonly class DeliveryExecutionScoringUpdater
{
    public function __construct(
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
        private LoggerInterface $logger
    )
    { }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    public function updateDeliveryExecutionScoringWithValues(
        DeliveryExecutionScoring $deliveryExecutionScoring,
        ?string $note,
        bool $suspicious,
        ?string $suspiciousNote,
        bool $notEnoughBasisForAssessment,
        ?string $notEnoughBasisForAssessmentNote,
    ): void {

        if(is_string($suspiciousNote) && trim($suspiciousNote) === '') {
            $suspiciousNote = null;
        }

        if(is_string($notEnoughBasisForAssessmentNote) && trim($notEnoughBasisForAssessmentNote) === '') {
            $notEnoughBasisForAssessmentNote = null;
        }

        try {
            $this->deliveryExecutionScoringRepository->beginTransaction();

            $deliveryExecutionScoring
                ->setNote($note)
                ->setSuspicious($suspicious)
                ->setSuspiciousNote($suspiciousNote)
                ->setNotEnoughBasisForAssessment($notEnoughBasisForAssessment)
                ->setNotEnoughBasisForAssessmentNote($notEnoughBasisForAssessmentNote);

            $this->deliveryExecutionScoringRepository->flush();
            $this->deliveryExecutionScoringRepository->commit();
        } catch (Exception $exception) {
            $this->logger->error(
                sprintf(
                    'An error occurred while updating delivery execution scoring with values, delivery execution scoring id "%s". Error message: "%s".',
                    $deliveryExecutionScoring->getId()->asString(),
                    $exception->getMessage()
                )
            );

            $this->deliveryExecutionScoringRepository->rollback();

            throw $exception;
        }
    }
}
