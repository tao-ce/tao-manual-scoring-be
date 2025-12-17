<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ScoringProject;
use App\Domain\Exception\EnrollmentNotFoundException;
use App\Domain\ValueObject\EnrollmentRole;
use App\Domain\ValueObject\EnrollmentStatus;
use App\Domain\ValueObject\Id\EnrollmentId;
use App\Model\Enrollment\TaskedEnrollment;
use App\Model\Enrollment\TaskedEnrollmentCollection;
use App\Repository\EnrollmentRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryCreator;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SerialIdGenerator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Service\Entity\UserCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EnrollmentRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const CRITERION_1 = 'criterion-1';
    private const CRITERION_2 = 'criterion-2';
    private const ROLE_SCORER = 'scorer';
    private const ROLE_REVIEWER = 'reviewer';

    private EnrollmentCreator $enrollmentCreator;
    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private TaskCreator $taskCreator;
    private EnrollmentRepository $subject;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->enrollmentCreator->setIdGenerator(new SerialIdGenerator());

        $this->itemCreator = static::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->subject = static::getContainer()->get(EnrollmentRepository::class);
    }

    public function testFindByIdThrowException(): void
    {
        $this->expectException(EnrollmentNotFoundException::class);
        $this->expectExceptionMessage('Enrollment with ID `one` does not exist');

        $enrollmentIdMock = $this->createMock(EnrollmentId::class);
        $enrollmentIdMock->method('asString')->willReturn('one');

        $this->subject->findById($enrollmentIdMock);
    }

    /**
     * @throws ReflectionException
     */
    public function testFindById(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        self::assertSame(
            $enrollment,
            $this->subject->findById($enrollment->getId())
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testFindByIds(): void
    {
        $fistUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $secondUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $thirdUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_3_REF);

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $firstEnrollment = $this->enrollmentCreator->enrollUser($fistUser, $scoringProject);
        $secondEnrollment = $this->enrollmentCreator->enrollUser($secondUser, $scoringProject);
        $thirdEnrollment = $this->enrollmentCreator->enrollUser($thirdUser, $scoringProject);

        $enrollmentCollection = $this->subject->findByIds(
            [
                $firstEnrollment->getId()->asString(),
                $secondEnrollment->getId()->asString(),
                $thirdEnrollment->getId()->asString()
            ]
        );

        self::assertSame($firstEnrollment, $enrollmentCollection->first());
        self::assertSame($secondEnrollment, $enrollmentCollection->next());
        self::assertSame($thirdEnrollment, $enrollmentCollection->next());
    }

    /**
     * @throws ReflectionException
     */
    public function testFindActiveByIdAndTenant(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $result = $this->subject->findActiveByIdAndTenant($enrollment->getId(), $scoringProject->getTenantId());
        self::assertSame($enrollment->getId(), $result->getId());
    }

    /**
     * @throws ReflectionException
     */
    public function testFindActiveByIdAndTenantThrowsExceptionOnNonActiveEnrollment(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $dismissedEnrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $dismissedEnrollment->setStatus(EnrollmentStatus::dismissed());
        $this->subject->persist($dismissedEnrollment);
        $this->subject->flush();

        $this->expectException(EnrollmentNotFoundException::class);
        $this->expectExceptionMessage(sprintf('Active enrollment with ID `%s` does not exist', $dismissedEnrollment->getId()->asString()));

        $this->subject->findActiveByIdAndTenant($dismissedEnrollment->getId(), $scoringProject->getTenantId());
    }

    /**
     * @throws ReflectionException
     */
    public function testFindActiveByIdAndTenantThrowsExceptionOnNonExistingEnrollment(): void
    {
        $nonExistingEnrollmentId = new EnrollmentId('12345');

        $this->expectException(EnrollmentNotFoundException::class);
        $this->expectExceptionMessage(sprintf('Active enrollment with ID `%s` does not exist', $nonExistingEnrollmentId->asString()));

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $this->subject->findActiveByIdAndTenant($nonExistingEnrollmentId, $scoringProject->getTenantId());
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testDoNotReturnDismissedEnrollments()
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $this->prepareEnrollment(
            $scoringProject,
            DeliveriesFixture::T1_DELIVERY_1_REF,
            WorkflowUsersFixture::T1_USER_1_REF,
            self::ROLE_SCORER,
            self::CRITERION_1,
            1,
            EnrollmentStatus::dismissed()
        );

        $enrollments = $this->subject->findEnrollmentsOfEligibleUsersWithWorkload(self::CRITERION_1, $scoringProject);

        $enrollment = $enrollments->getEnrollmentWithLeastLoad(EnrollmentRole::scorer());

        self::assertNull($enrollment);
    }

    /**x
     * @throws ReflectionException
     * @throws RandomException
     */
    private function prepareEnrollment(
        ScoringProject $scoringProject,
        string $deliveryRef,
        string $userRef,
        string $role,
        string $criterion,
        int $workload,
        EnrollmentStatus $enrollmentStatus
    ): ?Enrollment {
        $delivery = $this->getDeliveryByReference($deliveryRef);
        $user = $this->getUserByReference($userRef);
        $item = $this->itemCreator->createItem($delivery);
        $itemAttempts = $this->itemAttemptCreator->createItemAttempts($workload, $item);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $criterion, $role);

        if (!$enrollmentStatus->equalsTo(EnrollmentStatus::active())) {
            $enrollment->setStatus($enrollmentStatus);

            $this->subject->persist($enrollment);
            $this->subject->flush();
        }

        foreach ($itemAttempts as $itemAttempt) {
            $this->taskCreator->createTasks(1, $itemAttempt, 'scoring', $enrollment);
            // SCORED and SUBMITTED tasks should not affect the result
            $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment);
        }

        return $enrollment;
    }

    /**
     * @throws ReflectionException
     */
    public function testFindAllTaskedEnrollments(): void
    {
        /** @var DeliveryCreator $deliveryCreator */
        $deliveryCreator = static::getContainer()->get(DeliveryCreator::class);

        /** @var ItemAttemptCreator $itemAttemptCreator */
        $itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);

        /** @var DeliveryToScoringProjectLinker $deliveryLinker */
        $deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);

        /** @var UserCreator $itemAttemptCreator */
        $userCreator = static::getContainer()->get(UserCreator::class);

        $userScorer = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $userReviewer = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $userLti = $userCreator->createUser('tenant-1', ($ltiUsername = 'scorer1'), '');

        $scoringProject1 = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF);
        $deliverySP1 = $deliveryCreator->createDelivery('foo1', 'baz1', 'qux1', $scoringProject1->getTenantId());
        $itemAttemptSP1Group1 = $itemAttemptCreator->createItemAttemptWithTestTakerGroup($deliverySP1, 'group-1');
        $deliveryLinker->linkDelivery($deliverySP1, $scoringProject1);

        $scorerEnrollment = $this->enrollmentCreator->enrollUser($userScorer, $scoringProject1, 'group-1');
        $reviewerEnrollment = $this->enrollmentCreator->enrollUser($userReviewer, $scoringProject1, 'group-1', 'reviewer');
        $ltiEnrollment = $this->enrollmentCreator->enrollUser($userLti, $scoringProject1, null);

        $this->taskCreator->createScoringTasks(4, $itemAttemptSP1Group1, $scorerEnrollment, 'submitted');
        $this->taskCreator->createReviewTasks(1, $itemAttemptSP1Group1, $reviewerEnrollment);
        $this->taskCreator->createReviewTasks(1, $itemAttemptSP1Group1, $ltiEnrollment);

        # region Garbage data, what's below should not be included in the calculations.
        $scoringProject2 = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_4_REF);

        $deliverySP2 = $deliveryCreator->createDelivery('foo2', 'baz2', 'qux2', $scoringProject2->getTenantId());
        $deliveryLinker->linkDelivery($deliverySP2, $scoringProject2);

        $itemAttemptSP2Group1 = $itemAttemptCreator->createItemAttemptWithTestTakerGroup($deliverySP2, 'group-1');

        $scorerEnrollment = $this->enrollmentCreator->enrollUser($userScorer, $scoringProject2, 'group-1');
        $reviewerEnrollment = $this->enrollmentCreator->enrollUser($userReviewer, $scoringProject2, 'group-1', 'reviewer');
        $ltiEnrollment = $this->enrollmentCreator->enrollUser($userLti, $scoringProject2, null);

        $this->taskCreator->createScoringTasks(5, $itemAttemptSP2Group1, $scorerEnrollment, 'submitted');
        $this->taskCreator->createReviewTasks(2, $itemAttemptSP2Group1, $reviewerEnrollment);
        $this->taskCreator->createScoringTasks(2, $itemAttemptSP2Group1, $ltiEnrollment);
        # endregion

        self::assertEquals(
            new TaskedEnrollmentCollection(
                TaskedEnrollment::createAsExisting(
                    new EnrollmentId('1'),
                    WorkflowUsersFixture::getUsernameFromReference(WorkflowUsersFixture::T1_USER_1_REF),
                    'scorer',
                    'group-1',
                    4
                ),
                TaskedEnrollment::createAsExisting(
                    new EnrollmentId('2'),
                    WorkflowUsersFixture::getUsernameFromReference(WorkflowUsersFixture::T1_USER_2_REF),
                    'reviewer',
                    'group-1',
                    1
                ),
                TaskedEnrollment::createAsExisting(
                    new EnrollmentId('3'),
                    $ltiUsername,
                    'scorer',
                    null,
                    1
                )
            ),
            $this->subject->findAllTaskedEnrollments($scoringProject1)
        );
    }

    public function leastLoadedEnrollmentDataProvider(): array
    {
        return [
            'consider-load-properly' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::CRITERION_1,
                [
                    [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_1_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_1,
                        10,
                    ],
                    [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_2_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_1,
                        20,
                    ],
                    'expected' => [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_3_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_1,
                        5,
                    ],
                ],
            ],
            'consider-role-properly' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::CRITERION_1,
                [
                    'expected' => [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_1_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_1,
                        4,
                    ],
                    [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_1_REF,
                        self::ROLE_REVIEWER,
                        self::CRITERION_1,
                        3,
                    ],
                ],
            ],
            'consider-criterion-properly' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::CRITERION_1,
                [
                    'expected' => [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_1_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_1,
                        4,
                    ],
                    [
                        DeliveriesFixture::T1_DELIVERY_1_REF,
                        WorkflowUsersFixture::T1_USER_1_REF,
                        self::ROLE_SCORER,
                        self::CRITERION_2,
                        3,
                    ],
                ],
            ],
        ];
    }
}
