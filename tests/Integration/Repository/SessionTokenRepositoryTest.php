<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Repository\SessionTokenRepository;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SessionTokenRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    /** @var SessionTokenCreator */
    private $sessionTokenCreator;

    /** @var SessionTokenRepository */
    private $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(WorkflowUsersFixture::class);
        $this->executeFixtures();

        $this->sessionTokenCreator = self::getContainer()->get(SessionTokenCreator::class);
        $this->subject = self::getContainer()->get(SessionTokenRepository::class);
    }

    public function testFindByIdThrowsException(): void
    {
        $this->expectException(SessionTokenNotFoundException::class);
        $this->expectExceptionMessage('Session Token with ID `foo` does not exist');

        $this->subject->findById(new SessionTokenId('foo'));
    }

    public function testFindById(): void
    {
        $sessionToken = $this->sessionTokenCreator
            ->create($this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF), null);

        self::assertSame(
            $sessionToken,
            $this->subject->findById($sessionToken->getId())
        );
    }

    public function testFindByUserThrowsException(): void
    {
        $this->expectException(SessionTokenNotFoundException::class);
        $this->expectExceptionMessage('Session Token for User with ID `t1-user-1` does not exist');

        $this->subject->findByUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF)
        );
    }

    public function testFindByUser(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, null);

        self::assertSame(
            $sessionToken,
            $this->subject->findByUser($user)
        );
    }

    public function testDeleteAllTokensFromUserExcept(): void
    {
        $count = 3;
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $sessionTokens = [];
        for ($i = 0; $i < $count; $i++) {
            $sessionTokens[$i] = $this->sessionTokenCreator->create($user, ['i' => $i]);
        }

        self::assertEquals($count, $this->subject->count(['user' => $user]));
        $this->subject->deleteAllTokensFromUserExcept($user, ($sessionTokens[$count - 1])->getId());
        self::assertEquals(1, $this->subject->count(['user' => $user]));
    }
}
