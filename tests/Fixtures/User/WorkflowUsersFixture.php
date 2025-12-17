<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\User;

use App\Domain\Entity\User;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Carbon\Carbon;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Create 4 Workflow Users - 2 per every Tenant.
 */
class WorkflowUsersFixture extends Fixture
{
    use FixtureReferenceResolverTrait;

    // Tenant 1

    public const T1_USER_1_REF = 't1-user-1'; // This User will act as a scorer with limited Assignment Criteria.
    public const T1_USER_2_REF = 't1-user-2'; // This User will act as a reviewer with limited Assignment Criteria.
    public const T1_USER_3_REF = 't1-user-3'; // This User will act as a scorer with unlimited Assignment Criteria.
    public const T1_USER_4_REF = 't1-user-4'; // This User will act as a reviewer with unlimited Assignment Criteria.
    public const T1_USER_5_REF = 't1-user-5'; // This User won't be enrolled

    // Tenant 2

    public const T2_USER_1_REF = 't2-user-1'; // This User will act as a scorer with unlimited Assignment Criteria.
    public const T2_USER_2_REF = 't2-user-2'; // This User will act as a reviewer with unlimited Assignment Criteria.

    /**
     * @throws ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        /**
         * @var string $userReference
         */
        foreach ($this->getUsersData() as $userReference => $roles) {

            $user = new User(
                self::getUsernameFromReference($userReference),
                $roles
            );

            $this->setId($user, $userReference);

            $manager->persist($user);
            $this->setReference($userReference, $user);
        }

        $manager->flush();
    }

    private function getUsersData(): array
    {
        return [
            // Tenant 1
            self::T1_USER_1_REF => [],
            self::T1_USER_2_REF => [],
            self::T1_USER_3_REF => [],
            self::T1_USER_4_REF => [],
            self::T1_USER_5_REF => [],
            // Tenant 2
            self::T2_USER_1_REF => [],
            self::T2_USER_2_REF => [],
        ];
    }

    public static function getUsernameFromReference(string $reference): string
    {
        return str_replace('user-', 'u', $reference);
    }
}
