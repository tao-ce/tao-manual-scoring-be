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
    /** @var array<string, object> */
    private static array $localReferences = [];

    public static function clearLocalReferences(): void
    {
        self::$localReferences = [];
    }

    public static function getLocalReference(string $name): ?object
    {
        return self::$localReferences[$name] ?? null;
    }

    protected function setLocalReference(string $name, object $reference): void
    {
        self::$localReferences[$name] = $reference;
    }

    /**
     * @throws ReflectionException
     */
    protected function setId($delivery, string $id): void
    {
        $reflector = new ReflectionClass($delivery);

        if (!$reflector->hasProperty('id')) {
            return;
        }

        $idProperty = $reflector->getProperty('id');
        /** @noinspection PhpExpressionResultUnusedInspection */
        $idProperty->setAccessible(true);
        $idProperty->setValue($delivery, $id);
    }

    public function getReference(string $name, string $class): object
    {
        $local = self::getLocalReference($name);
        if ($local !== null) {
            return $local;
        }

        return parent::getReference($name, $class);
    }
}
