<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\User;

use App\Domain\Entity\User;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Persistence\ObjectManager;

class LtiUsersFixture extends Fixture
{
    use FixtureReferenceResolverTrait;

    public const T1_LTI_USER_REF = 't1-lti-user';
    public const T2_LTI_USER_REF = 't2-lti-user';

    /**
     * @throws \ReflectionException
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
            $user->setRoles($roles);

            $manager->persist($user);
            $this->setReference($userReference, $user);
        }

        $manager->flush();
    }

    private function getUsersData(): array
    {
        return [
            self::T1_LTI_USER_REF => [User::ROLE_LTI_USER],
            self::T2_LTI_USER_REF => [User::ROLE_LTI_USER],
        ];
    }

    public static function getUsernameFromReference(string $reference): string
    {
        return str_replace('-', '', $reference);
    }
}
