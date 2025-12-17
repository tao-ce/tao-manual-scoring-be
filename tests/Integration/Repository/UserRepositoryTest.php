<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\User;
use App\Domain\Exception\UserNotFoundException;
use App\Repository\UserRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class UserRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const VALID_USERNAME = 'username';

    /** @var EnrollmentCreator */
    private $enrollmentCreator;

    /** @var ItemAttemptCreator */
    private $itemAttemptCreator;

    /** @var TaskCreator */
    private $taskCreator;

    /** @var UserRepository */
    private $subject;

    /** @var string */
    private $tenant1;

    protected function setUp(): void
    {
        $kernel = static::bootKernel();
        $this->setUpDatabase($kernel);

        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(LtiUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->executeFixtures();

        $this->tenant1 = 'tenant-1';
        $this->subject = static::getContainer()->get(UserRepository::class);
    }

    public function testItCanFindUserByUsername(): void
    {
        $t1User1Username = WorkflowUsersFixture::getUsernameFromReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user = $this->subject->findByUsername($t1User1Username, $this->tenant1);

        self::assertInstanceOf(User::class, $user);
        self::assertEquals($t1User1Username, $user->getUsername());
        self::assertNotEmpty($user->getId());
    }

    public function testItThrowsExceptionIfNoUserFound(): void
    {
        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessage('User with username "non-existing" does not exist');

        $this->subject->findByUsername('non-existing', $this->tenant1);
    }

    public function testItThrowsExceptionIfUserWithSpecifiedUsernameDoesNotExistAtSpecifiedTenant(): void
    {
        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessage(
            sprintf('User with username "%s" does not exist', WorkflowUsersFixture::T2_USER_1_REF)
        );

        $this->subject->findByUsername(WorkflowUsersFixture::T2_USER_1_REF, $this->tenant1);
    }

    public function testItCanSaveUserToDatabase(): void
    {
        $user = new User($this->tenant1, self::VALID_USERNAME);

        $this->subject->persist($user);
        $this->subject->flush();

        $user = $this->subject->findByUsername(self::VALID_USERNAME, $this->tenant1);
        self::assertNotEmpty($user);
        self::assertEquals(self::VALID_USERNAME, $user->getUsername());
    }
}
