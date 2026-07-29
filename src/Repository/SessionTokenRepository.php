<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\SessionToken;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method SessionToken|null find($id, $lockMode = null, $lockVersion = null)
 * @method SessionToken|null findOneBy(array $criteria, array $orderBy = null)
 */
class SessionTokenRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SessionToken::class);
    }

    /** @throws SessionTokenNotFoundException */
    public function findById(SessionTokenId $id): SessionToken
    {
        $sessionToken = $this->find($id);

        if (null === $sessionToken) {
            throw SessionTokenNotFoundException::fromFindById($id);
        }

        return $sessionToken;
    }

    public function deleteAllTokensFromUserExcept(string $userId, SessionToken $sessionToken): void
    {
        $queryBuilder = $this->createQueryBuilder('st')
            ->delete()
            ->where('st.userId = :userId')
            ->andWhere('st.tenantId = :tenantId')
            ->andWhere('st.id != :sessionTokenId')
            ->setParameter('userId', $userId)
            ->setParameter('tenantId', $sessionToken->getTenantId())
            ->setParameter('sessionTokenId', $sessionToken->getId());

        $queryBuilder->getQuery()->execute();
    }

    public function findSessionTokenByUserIdAndTenantId(string $userId , string $tenantId): SessionToken
    {
        try {
            return $this->createQueryBuilder('st')
                ->where('st.userId = :userId')
                ->andWhere('st.tenantId = :tenantId')
                ->setParameter('userId', $userId)
                ->setParameter('tenantId', $tenantId)
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $exception) {
            throw SessionTokenNotFoundException::fromFindByUser($userId);
        }
    }

    public function findSessionTokensByExternalSessionId(string $tenantId, string $externalSessionId): array
    {
        return $this->createQueryBuilder('st')
            ->where('st.tenantId = :tenantId')
            ->andWhere('st.externalSessionId = :externalSessionId')
            ->setParameter('tenantId', $tenantId)
            ->setParameter('externalSessionId', $externalSessionId)
            ->getQuery()
            ->getResult();
    }
}
