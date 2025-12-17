<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Factory\DeliveryExecutionScoringFactory;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Service\DeliveryExecutionScoring\Exception\DeliveryExecutionScoringAlreadyExistsException;
use Psr\Log\LoggerInterface;
use Throwable;
readonly class DeliveryExecutionScoringCreator
{
    public function __construct(
        private DeliveryExecutionScoringFactory $deliveryExecutionScoringFactory,
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
        private LoggerInterface $logger
    ) { }

    /**
     * @throws DeliveryExecutionScoringAlreadyExistsException
     */
    public function create(
        string $userId,
        string $taoDeliveryExecutionId,
        ?string $note,
        bool $suspicious,
        ?string $suspiciousNote,
        string $tenantId
    ): DeliveryExecutionScoring
    {
        try {

            $this->ensureDeliveryExecutionScoringDoesNotExist($taoDeliveryExecutionId, $userId);

            $deliveryExecutionScoring = $this->deliveryExecutionScoringFactory->create(
                $userId,
                $taoDeliveryExecutionId,
                $note,
                $suspicious,
                $suspiciousNote,
            );
            $this->deliveryExecutionScoringRepository->persist($deliveryExecutionScoring);
            $this->deliveryExecutionScoringRepository->flush();

        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Error on attempt to create Delivery Execution Scoring for user ID %s and delivery execution ID %s: %s',
                    $tenantId,
                    $userId,
                    $taoDeliveryExecutionId,
                    $exception->getMessage()
                )
            );

            throw $exception;
        }

        $this->logger->info(
            sprintf(
                '[T:%s] Delivery Execution Scoring has been created for user ID %s and delivery execution ID %s',
                $tenantId,
                $userId,
                $taoDeliveryExecutionId
            )
        );

        return $deliveryExecutionScoring;
    }

    /**
     * @throws DeliveryExecutionScoringAlreadyExistsException
     */
    private function ensureDeliveryExecutionScoringDoesNotExist(string $taoDeliveryExecutionId, string $userId): void
    {
        try {
            $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId($taoDeliveryExecutionId, $userId);
        } catch (DeliveryExecutionScoringNotFoundException $exception) {
            return;
        }

        throw DeliveryExecutionScoringAlreadyExistsException::fromAlreadyExists($taoDeliveryExecutionId, $userId);
    }
}
