<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use ReflectionClass;
use ReflectionException;

abstract class AbstractEntityCreator
{
    use FixtureReferenceResolverTrait;

    protected EntityManagerInterface $entityManager;
    protected ORMExecutor $fixtureExecutor;

    protected ?IdGenerator $idGenerator = null;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->fixtureExecutor = new ORMExecutor($entityManager, new ORMPurger($entityManager));
    }

    protected function getFixtureByReference(string $reference, string $className): object
    {
        return $this->fixtureExecutor->getReferenceRepository()->getReference($reference, $className);
    }

    /**
     * @throws ReflectionException
     */
    protected function setId($entity): void
    {
        if ($this->idGenerator) {
            $reflector = new ReflectionClass($entity);

            $idProperty = $reflector->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue(
                $entity,
                $this->idGenerator->create()
            );
        }
    }

    public function setIdGenerator(IdGenerator $idGenerator): void
    {
        $this->idGenerator = $idGenerator;
    }
}
