<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Task;

use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\OutcomeDeclaration\OutcomeDeclarationsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SerialIdGenerator;
use App\Tests\Service\Entity\SessionTokenCreator;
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
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskCreator->setIdGenerator(new SerialIdGenerator(1, 'task-'));
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);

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
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOther = $this->taskCreator->createTasksOfEachStatus(10, $itemAttempt);

        foreach ($tasksAssignedToOther as $task) {
            $response = $this->sendGetTaskRequest($task->getId(), $user);


            $this->assertNotFoundError(
                $response,
                sprintf('Task with ID %s does not exist', $task->getId()->asString())
            );
        }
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
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasks = $this->taskCreator->createTasksOfEachStatus(10, $itemAttempt);

        foreach ($tasks as $task) {
            $response = $this->sendGetRequest(sprintf('/api/v1/tasks/%s', $task->getId()->asString()), null, null, false);
            $this->assertUnauthorizedError($response);
        }
    }
    private function sendGetTaskRequest(TaskId $taskId, ?User $user = null): Response
    {
        return $this->sendGetRequest(sprintf('/api/v1/tasks/%s', $taskId->asString()), $user);
    }

    private function createSessionTokenForUser(User $user, string $tenantId = 'tenant-1'): SessionToken
    {
        return $this->sessionTokenCreator->create($user, ['tenantId' => $tenantId]);
    }
}
