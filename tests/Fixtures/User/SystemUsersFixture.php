<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\User;

use App\Domain\Entity\User;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Create 3 System Users.
 *
 * Tenant 1:
 *  - 2 Scoring Project Managers
 *
 * Tenant 2:
 *  - 1 Scoring Project Manager
 */
class SystemUsersFixture extends Fixture
{
    use FixtureReferenceResolverTrait;

    // Tenant: 1

    // Roles: [ROLE_SPM]
    public const T1_SPM_1_REF = 't1-spm-1';
    public const T1_SPM_2_REF = 't1-spm-2'; // To test one SPM can't delete another.

    // Tenant: 2

    // Roles: [ROLE_SPM]
    public const T2_SPM_1_REF = 't2-spm-1';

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
                []
            );

            $this->setId($user, $userReference);
            $user->setRoles($roles);
            $manager->persist($user);
            $this->setReference($userReference, $user);
        }

        $manager->flush();
    }

    private function getUsersData(): array
    {
        return [
            // Tenant 1
            self::T1_SPM_1_REF => [User::ROLE_SCORING_PROJECT_MANAGER],
            self::T1_SPM_2_REF => [User::ROLE_SCORING_PROJECT_MANAGER],
            // Tenant 2
            self::T2_SPM_1_REF => [User::ROLE_SCORING_PROJECT_MANAGER],
        ];
    }

    public static function getUsernameFromReference(string $reference): string
    {
        return str_replace('spm-', 'spm', $reference);
    }
}
