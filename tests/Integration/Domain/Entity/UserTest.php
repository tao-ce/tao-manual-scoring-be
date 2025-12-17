<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Integration\Domain\Entity;

use App\Domain\Entity\SessionToken;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class UserTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var SessionTokenCreator */
    private $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(WorkflowUsersFixture::class);
        $this->executeFixtures();

        $this->sessionTokenCreator = self::getContainer()->get(SessionTokenCreator::class);
    }

    public function testCascadeDeleteSessionToken(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $this->sessionTokenCreator->create($user, null);

        $this->assertSame(1, $this->countSessionTokens());

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $this->assertSame(0, $this->countSessionTokens());
    }

    private function countSessionTokens(): int
    {
        return $this->entityManager
            ->getRepository(SessionToken::class)
            ->count([]);
    }
}
