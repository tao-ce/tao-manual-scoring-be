<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\ItemNotFoundException;
use App\Domain\ValueObject\Id\ItemId;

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
        $item = $this->find($id->asString());

        if (!$item) {
            throw ItemNotFoundException::fromFindById($id);
        }

        return $item;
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


    public function findByUserAndTenant(User $user, string $tenantId, bool $appeal): ItemCollection
    {
        $queryBuilder =
            $this->createQueryBuilder('i')
                ->join('i.itemAttempts', 'ia', Join::WITH, 'ia.current = :itemAttemptCurrent')
                ->join(
                    'ia.tasks',
                    't',
                    Join::WITH,
                    't.status != :statusCancelled and t.sessionTokenId IS NOT NULL and t.userId = :userId'
                )
                ->where('i.tenantId = :tenantId')
                ->andWhere('t.appeal = :appeal')
                ->setParameter(':userId', $user->getUsername())
                ->setParameter('tenantId', $tenantId)
                ->setParameter('itemAttemptCurrent', true)
                ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
                ->setParameter('appeal', $appeal)
                ->addOrderBy('i.testTitle')
                ->addOrderBy('t.orderNumber');

        return new ItemCollection($queryBuilder->getQuery()->getResult());
    }
}
