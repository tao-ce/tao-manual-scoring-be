<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Service\Task;

use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskScore;
use App\Domain\Entity\User;
use App\Factory\GuzzleClientFactory;
use App\Repository\TaskRepository;
use App\Service\Task\Exception\TaskSubmitterException;
use App\Service\Task\TaskSubmitter;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\LtiUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Mocks\Factory\GuzzleClientFactory as TestGuzzleClientFactory;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ScoringViolationCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Carbon\Carbon;
use GuzzleHttp\Psr7\Request;
use InvalidArgumentException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TaskSubmitterTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private DeliveryToScoringProjectLinker $deliveryLinker;
    private EnrollmentCreator $enrollmentCreator;
    private ScoringViolationCreator $scoringViolationCreator;
    private TaskCreator $taskCreator;
    private TaskRepository $taskRepository;
    private TaskSubmitter $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(0));

        $this->setUpDatabase(static::bootKernel());

        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->scoringViolationCreator = static::getContainer()->get(ScoringViolationCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskRepository = static::getContainer()->get(TaskRepository::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->subject = static::getContainer()->get(TaskSubmitter::class);
    }


    private function assertTasksHaveStatus(array $tasks, string $expectedStatus): void
    {
        /** @var Task $task */
        foreach ($tasks as $task) {
            // load fresh task data from db
            $task = $this->taskRepository->find($task->getId());

            self::assertSame($expectedStatus, $task->getStatus());
        }
    }

    public function testSubmitTasksOfUserLtiWithWrongUser(): void
    {
        $this->expectException(TaskSubmitterException::class);
        $this->expectExceptionMessage('User does not have the LTI role');

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $this->subject->submitTasksOfUserLti($user, 'scoring');
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     * @throws TaskSubmitterException
     */
    public function testSubmitTasksOfUserLti(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->deliveryLinker->linkDelivery(
            $itemAttempt->getItem()->getDelivery(),
            $scoringProject
        );

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $scoredTasks = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment);

        $outcomeDeclaration = new OutcomeDeclaration('qtiIdentifier', 0, 10, $itemAttempt->getItem());
        $this->entityManager->persist($outcomeDeclaration);

        $this->createScores($scoredTasks, $outcomeDeclaration);

        $this->entityManager->clear();

        $this->subject->submitTasksOfUserLti($user, 'scoring');

        $this->entityManager->clear();

        $this->assertTasksHaveStatus($scoredTasks, 'submitted');
    }

    /** @var Task[] $tasks */
    private function createScores(array $tasks, OutcomeDeclaration $outcomeDeclaration): void
    {
        foreach ($tasks as $task) {
            $taskScore = new TaskScore($task, $outcomeDeclaration);
            $taskScore->setValue(0);
            $task->getScores()->add($taskScore);

            $this->entityManager->persist($taskScore);
        }

        $this->entityManager->flush();
    }
}
