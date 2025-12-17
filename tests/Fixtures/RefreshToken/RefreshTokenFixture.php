<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\RefreshToken;

use App\Domain\Entity\RefreshToken;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Carbon\Carbon;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Creates 1 Refresh Token.
 */
class RefreshTokenFixture extends Fixture implements DependentFixtureInterface
{
    use FixtureReferenceResolverTrait;

    public const VALID_REFRESH_TOKEN = 'someValidRefreshToken';

    public function getDependencies(): array
    {
        return [
            WorkflowUsersFixture::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $token = new RefreshToken(
            self::VALID_REFRESH_TOKEN,
            $user,
            Carbon::now()->addHour()
        );

        $manager->persist($token);
        $manager->flush();
    }
}
