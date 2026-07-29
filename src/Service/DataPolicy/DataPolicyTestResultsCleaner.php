<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DataPolicy;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DataPolicyTestResultsCleaner
{
    private const DELIVERY_EXECUTION_RELATED_MODELS = [
        'App\\Domain\\Entity\\DeliveryExecutionScoring',
        'App\\Domain\\Entity\\ItemAttempt',
        'App\\Domain\\Entity\\TestAttempt',
    ];

    private const USER_RELATED_MODELS = [
        'App\\Domain\\Entity\\DeliveryExecutionScoring',
        'App\\Domain\\Entity\\SessionToken',
        'App\\Domain\\Entity\\Task',
    ];

    private const TEST_TAKER_RELATED_MODELS = [
        'App\\Domain\\Entity\\ItemAttempt',
        'App\\Domain\\Entity\\TestAttempt',
    ];


    public function __construct(
        private EntityManagerInterface $entityManager,
        private Connection $connection,
    ) {}

    /**
     * Returns true when there is no remaining data for the user in Postgres.
     */
    public function isFullyRemoved(string $dataSubjectRawId): bool
    {
        if ($dataSubjectRawId === '') {
            throw new \InvalidArgumentException('dataSubjectRawId must be non-empty.');
        }

        foreach (self::USER_RELATED_MODELS as $model) {
            $qb = $this->entityManager->createQueryBuilder();

            $count = (int) $qb
                ->select('COUNT(model)')
                ->from($model, 'model')
                ->where('model.userId = :userId')
                ->setParameter('userId', $dataSubjectRawId)
                ->getQuery()
                ->getSingleScalarResult();

            if ($count > 0) {
                return false;
            }
        }

        foreach (self::TEST_TAKER_RELATED_MODELS as $model) {
            $qb = $this->entityManager->createQueryBuilder();

            $count = (int) $qb
                ->select('COUNT(model)')
                ->from($model, 'model')
                ->where('model.taoTestTakerId = :userId')
                ->setParameter('userId', $dataSubjectRawId)
                ->getQuery()
                ->getSingleScalarResult();

            if ($count > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string[] $deliveryExecutionIds
     */
    public function deleteByUserOrDeliveryExecutions(string $dataSubjectRawId, array $deliveryExecutionIds): void
    {
        if ($dataSubjectRawId === '') {
            throw new \InvalidArgumentException('dataSubjectRawId must be non-empty.');
        }

        $this->connection->beginTransaction();
        try {
            if (!empty($deliveryExecutionIds)) {
                $sql = <<<SQL
                    WITH target_items AS (
                        SELECT id FROM item_attempts WHERE tao_delivery_execution_id IN (:ids)
                    ),
                    target_tests AS (
                        SELECT id FROM test_attempts WHERE tao_delivery_execution_id IN (:ids)
                    ),
                    tasks_to_delete AS (
                        SELECT id FROM tasks
                        WHERE item_attempt_id IN (SELECT id FROM target_items)
                        OR test_attempt_id IN (SELECT id FROM target_tests)
                    ),
                    deleted_submissions AS (
                        DELETE FROM task_submissions 
                        WHERE task_id IN (SELECT id FROM tasks_to_delete)
                    )
                    DELETE FROM tasks 
                    WHERE id IN (SELECT id FROM tasks_to_delete)
                    SQL;

                $this->connection->executeStatement(
                    $sql,
                    ['ids' => $deliveryExecutionIds],
                    ['ids' => ArrayParameterType::STRING]
                );

                // cleanup by delivery executions
                foreach (self::DELIVERY_EXECUTION_RELATED_MODELS as $model) {
                    $this->entityManager->createQueryBuilder()
                        ->delete($model, 'model')
                        ->where('model.taoDeliveryExecutionId IN (:ids)')
                        ->setParameter('ids', $deliveryExecutionIds)
                        ->getQuery()
                        ->execute();
                }
            }

            // cleanup by user id
            foreach (self::USER_RELATED_MODELS as $model) {
                $this->entityManager->createQueryBuilder()
                    ->delete($model, 'model')
                    ->where('model.userId = :userId')
                    ->setParameter('userId', $dataSubjectRawId)
                    ->getQuery()
                    ->execute();
            }

            foreach (self::TEST_TAKER_RELATED_MODELS as $model) {
                $this->entityManager->createQueryBuilder()

                    ->delete($model, 'model')
                    ->where('model.taoTestTakerId = :userId')
                    ->setParameter('userId', $dataSubjectRawId)
                    ->getQuery()
                    ->execute();
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
