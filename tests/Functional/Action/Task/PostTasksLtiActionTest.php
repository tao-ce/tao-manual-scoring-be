<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Task;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Repository\TaskRepository;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\OutcomeDeclaration\OutcomeDeclarationsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class PostTasksLtiActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use ErrorResponseTestingTrait;
    use HttpRequestTestingTrait;

    private TaskCreator $taskCreator;
    private TaskRepository $taskRepository;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);

        $this->taskCreator = self::getContainer()->get(TaskCreator::class);
        $this->taskRepository = self::getContainer()->get(TaskRepository::class);
        $this->sessionTokenCreator = self::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(SystemUsersFixture::class);
        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->addFixture(OutcomeDeclarationsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @dataProvider scoredTasksDataProvider
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testScoredTasksCanBeSubmitted(string $taskType, string $scoringTaskStatus, string $reviewTaskStatus): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);
        $sessionToken = $this->createSessionTokenForUser($user);

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $scoringTasks = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt);
        $reviewTasks = $this->taskCreator->createRandomNumberOfScoredReviewTasks($itemAttempt);

        $response = $this->sendPostTasksLtiRequest($user, ['taskType' => $taskType, 'currentTask' => '123']);

        self::assertSame(Response::HTTP_ACCEPTED, $response->getStatusCode());

        $this->assertTasksHaveStatus($scoringTasks, $scoringTaskStatus);
        $this->assertTasksHaveStatus($reviewTasks, $reviewTaskStatus);
    }

    public function scoredTasksDataProvider(): array
    {
        return [
            'submit-scoring-tasks' => ['scoring', 'submitted', 'scored'],
            'submit-review-tasks' => ['review', 'scored', 'submitted'],
        ];
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testScoredTasksOfOtherUserStayUntouched(): void
    {
        $firstUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $firstUser->setRoles([User::ROLE_LTI_USER]);
        $sessionToken1 = $this->createSessionTokenForUser($firstUser);

        $secondUser = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $sessionToken2 = $this->createSessionTokenForUser($secondUser);

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->setTargetUser($firstUser);
        $this->taskCreator->setSessionTokenId($sessionToken1->getId()->asString());
        $tasksToBeSubmitted = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt);

        $this->taskCreator->setTargetUser($secondUser);
        $this->taskCreator->setSessionTokenId($sessionToken2->getId()->asString());
        $tasksToStayScored = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt);

        $response = $this->sendPostTasksLtiRequest($firstUser, ['taskType' => 'scoring', 'currentTask' => '123']);

        self::assertSame(Response::HTTP_ACCEPTED, $response->getStatusCode());

        $this->assertTasksHaveStatus($tasksToBeSubmitted, 'submitted');
        $this->assertTasksHaveStatus($tasksToStayScored, 'scored');
    }

    public function testUnauthorizedRequestsAreNotAllowed(): void
    {
        $response = $this->sendPostRequest('/api/v1/tasks-lti-submit', null, [], false);

        $this->assertUnauthorizedError($response);
    }

    /**
     * @dataProvider invalidTaskTypesDataProvider
     */
    public function testSubmitFailsWithInvalidTaskType(?string $taskType, string $expectedErrMsg): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $body = [];
        if (null !== $taskType) {
            $body = ['taskType' => $taskType, 'currentTask' => '123'];
        }

        $response = $this->sendPostTasksLtiRequest($user, $body);

        $this->assertBadRequestError($response, $expectedErrMsg);
    }

    public function invalidTaskTypesDataProvider(): array
    {
        return [
            'not-present' => [null, '[taskType]: This field is missing'],
            'empty-string' => ['', '[taskType]: This value should not be blank'],
            'not-supported-type' => ['fake-type', '[taskType]: The value you selected is not a valid choice'],
        ];
    }

    private function sendPostTasksLtiRequest(?User $user = null, array $requestBody = []): Response
    {
        return $this->sendPostRequest('/api/v1/tasks-lti-submit', $user, $requestBody);
    }

    /**
     * @param Task[] $tasks
     */
    private function assertTasksHaveStatus(array $tasks, string $expectedStatus): void
    {
        $this->entityManager->clear();

        foreach ($tasks as $task) {
            $updatedTask = $this->taskRepository->find($task->getId());

            self::assertSame($expectedStatus, $updatedTask->getStatus());
        }
    }

    private function createSessionTokenForUser(User $user, string $tenantId = 'tenant-1'): SessionToken
    {
        return $this->sessionTokenCreator->create($user, ['tenantId' => $tenantId]);
    }
}
