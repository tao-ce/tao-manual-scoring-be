<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Task;

use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\OutcomeDeclaration\OutcomeDeclarationsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ScoringViolationCreator;
use App\Tests\Service\Entity\SerialIdGenerator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Carbon\Carbon;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class GetTaskActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use ErrorResponseTestingTrait;
    use HttpRequestTestingTrait;

    private object $taskCreator;
    private EnrollmentCreator $enrollmentCreator;
    private DeliveryToScoringProjectLinker $deliveryToScoringProjectLinker;
    private ScoringViolationCreator $scoringViolationCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskCreator->setIdGenerator(new SerialIdGenerator(1, 'task-'));
        $this->deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->scoringViolationCreator = static::getContainer()->get(ScoringViolationCreator::class);

        $this->addFixture(SystemUsersFixture::class);
        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->addFixture(OutcomeDeclarationsFixture::class);
        $this->executeFixtures();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        Carbon::setTestNow();
    }

    /**
     * @throws ReflectionException
     */
    public function testWorkflowUserCannotGetTaskAssignedToOtherUser(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $otherUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $enrollment = $this->enrollmentCreator->enrollUser($otherUser, $scoringProject);
        $tasksAssignedToOther = $this->taskCreator->createTasksOfEachStatus(10, $itemAttempt, $enrollment);

        foreach ($tasksAssignedToOther as $task) {
            $response = $this->sendGetTaskRequest($task->getId(), $user);


            $this->assertNotFoundError(
                $response,
                sprintf('Task with ID %s does not exist', $task->getId()->asString())
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testWorkflowUserCannotAccessTaskIfScoringProjectIsInactive(): void
    {
        Carbon::setTestNow(Carbon::now()->addYears(3));

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_3_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D3_I1_ITEM_ATTEMPT_1_REF);

        $this->deliveryToScoringProjectLinker->linkDelivery(
            $itemAttempt->getItem()->getDelivery(),
            $scoringProject
        );

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $task = $this->taskCreator->createTasks(1, $itemAttempt, 'scoring', $enrollment)[0];

        $response = $this->sendGetTaskRequest($task->getId(), $user);

        $this->assertConflictError($response, 'The linked scoring project is inactive');
    }

    public function testWorkflowUserCannotGetUnassignedTask(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $unassignedTasks = $this->taskCreator->createTasksOfEachStatus(10, $itemAttempt);

        foreach ($unassignedTasks as $task) {
            $response = $this->sendGetTaskRequest($task->getId(), $user);
            $this->assertNotFoundError(
                $response,
                sprintf('Task with ID %s does not exist', $task->getId()->asString())
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testUnauthorizedRequestsAreNotAllowed(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $tasks = $this->taskCreator->createTasksOfEachStatus(10, $itemAttempt, $enrollment);

        foreach ($tasks as $task) {
            $response = $this->sendGetTaskRequest($task->getId());
            $this->assertUnauthorizedError($response);
        }
    }
    private function sendGetTaskRequest(TaskId $taskId, User $user = null): Response
    {
        return $this->sendGetRequest(sprintf('/api/v1/tasks/%s', $taskId->asString()), $user);
    }
}
