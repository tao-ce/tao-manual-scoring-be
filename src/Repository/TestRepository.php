<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\TestCollection;
use App\Domain\Entity\Task;
use App\Domain\Entity\Test;
use App\Domain\Entity\User;
use App\Domain\Exception\TestNotFoundException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Test|null find($id, $lockMode = null, $lockVersion = null)
 * @method Test[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 * @method Test|null findOneBy(array $criteria, ?array $orderBy = null)
 */
class TestRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Test::class);
    }

    public function countAllByTaoDeliveryId(string $taoDeliveryId, string $tenantId): int
    {
        return $this->count([
            'taoDeliveryId' => $taoDeliveryId,
            'tenantId' => $tenantId,
        ]);
    }

    public function findByTaoDeliveryIdTenantAndLocale(string $taoDeliveryId, string $tenantId, ?string $locale): Test
    {
            $test = $this->findOneBy([
                'taoDeliveryId' => $taoDeliveryId,
                'tenantId' => $tenantId,
                'locale' => $locale,
            ]);

            if(!$test) {
                throw TestNotFoundException::fromFindByTaoDeliveryIdTenantAndLocale($taoDeliveryId, $tenantId, $locale);
            }

            return $test;
    }

    public function findAllByTaoDeliveryIds(array $testTaoDeliveryIdIds): TestCollection
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->where('t.taoDeliveryId IN (:testTaoDeliveryIdIds)')
            ->setParameter('testTaoDeliveryIdIds', $testTaoDeliveryIdIds);

        return new TestCollection($queryBuilder->getQuery()->getResult());
    }

    public function findByUserAndTenant(User $user, string $tenantId, bool $appeal): TestCollection
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->join('t.testAttempts', 'ta', Join::WITH, 'ta.current = :testAttemptCurrent')
            ->join(
                'ta.tasks',
                'tsk',
                Join::WITH,
                'tsk.status != :statusCancelled and tsk.sessionTokenId IS NOT NULL and tsk.userId = :userId'
            )
            ->where('t.tenantId = :tenantId')
            ->andWhere('tsk.appeal = :appeal')
            ->setParameter(':userId', $user->getUsername())
            ->setParameter('tenantId', $tenantId)
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('appeal', $appeal)
            ->addOrderBy('t.testTitle');

        return new TestCollection($queryBuilder->getQuery()->getResult());
    }
}
