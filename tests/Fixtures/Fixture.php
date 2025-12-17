<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use Doctrine\Bundle\FixturesBundle\Fixture as ParentFixture;
use ReflectionClass;
use ReflectionException;

abstract class Fixture extends ParentFixture
{
    /**
     * @throws ReflectionException
     */
    protected function setId($delivery, string $id): void
    {
        $reflector = new ReflectionClass($delivery);

        $idProperty = $reflector->getProperty('id');
        /** @noinspection PhpExpressionResultUnusedInspection */
        $idProperty->setAccessible(true);
        $idProperty->setValue($delivery, $id);
    }
}
