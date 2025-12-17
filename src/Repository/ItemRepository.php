<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\ItemNotFoundException;
use App\Domain\ValueObject\Id\ItemId;
use App\Model\Enrollment\EnrollmentBlueprint;
use App\Model\Enrollment\TaskedEnrollmentBlueprint;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Item|null find($id, $lockMode = null, $lockVersion = null)
 * @method Item[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 * @method Item|null findOneBy(array $criteria, ?array $orderBy = null)
 */
class ItemRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Item::class);
    }

    public function findById(ItemId $id): Item
    {
        $user = $this->find($id->asString());

        if (!$user) {
            throw ItemNotFoundException::fromFindById($id);
        }

        return $user;
    }


    public function findAllByTaoDeliveryIds(array $itemTaoDeliveryIdIds): ItemCollection
    {
        $queryBuilder = $this->createQueryBuilder('i')
            ->where('i.taoDeliveryId IN (:itemTaoDeliveryIdIds)')
            ->setParameter('itemTaoDeliveryIdIds', $itemTaoDeliveryIdIds);

        return new ItemCollection($queryBuilder->getQuery()->getResult());
    }

    public function countAllByTaoDeliveryId(string $taoDeliveryId, string $tenantId): int
    {
        return $this->count([
            'taoDeliveryId' => $taoDeliveryId,
            'tenantId' => $tenantId,
        ]);
    }

    public function findByTaoDeliveryIdTenantAndLocale(string $taoDeliveryId, string $tenantId, ?string $locale): ItemCollection
    {
        return new ItemCollection(
            $this->findBy([
                'taoDeliveryId' => $taoDeliveryId,
                'tenantId' => $tenantId,
                'locale' => $locale,
            ]));
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countDeliveriesOfItemsByTaoDeliveryIds(array $taoDeliveryIds) :int
    {
        $queryBuilder =  $this->createQueryBuilder('i')
            ->select('COUNT(DISTINCT(i.taoDeliveryId))')
            ->where('i.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('taoDeliveryIds', $taoDeliveryIds)
        ;

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }


    public function findByUserAndTenant(User $user, string $tenantId): ItemCollection
    {
        return new ItemCollection(
            $this->createQueryBuilder('i')
                ->join('i.itemAttempts', 'ia', Join::WITH, 'ia.current = :itemAttemptCurrent')
                ->join(
                    'ia.tasks',
                    't',
                    Join::WITH,
                    't.status != :statusCancelled and t.sessionTokenId IS NOT NULL and t.userId = :userId'
                )
                ->where('i.tenantId = :tenantId')
                ->setParameter(':userId', $user->getUsername())
                ->setParameter('tenantId', $tenantId)
                ->setParameter('itemAttemptCurrent', true)
                ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
                ->addOrderBy('i.testTitle')
                ->addOrderBy('t.orderNumber')
                ->getQuery()
                ->getResult()
        );
    }
}
