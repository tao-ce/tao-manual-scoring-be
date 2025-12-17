<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\EntityInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\ORMInvalidArgumentException;

abstract class AbstractRepository extends ServiceEntityRepository
{
    /**
     * @throws ORMInvalidArgumentException
     */
    public function persist(EntityInterface $entity): void
    {
        $this->_em->persist($entity);
    }

    /**
     * @throws ORMInvalidArgumentException
     */
    public function remove(EntityInterface $entity): void
    {
        $this->_em->remove($entity);
    }

    public function flush(): void
    {
        $this->_em->flush();
    }

    /**
     * @throws Exception
     */
    public function beginTransaction(): bool
    {
        return $this->getEntityManager()->getConnection()->beginTransaction();
    }

    /**
     * @throws Exception
     */
    public function commit(): bool
    {
        return $this->getEntityManager()->getConnection()->commit();
    }

    /**
     * @throws Exception
     */
    public function rollBack(): bool
    {
        return $this->getEntityManager()->getConnection()->rollBack();
    }

    public function refresh(EntityInterface $entity): void
    {
        $this->getEntityManager()->refresh($entity);
    }
}
