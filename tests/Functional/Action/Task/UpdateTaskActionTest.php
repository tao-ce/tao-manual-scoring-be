<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Task;

use App\Domain\Entity\SessionToken;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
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
use Carbon\Carbon;
use Exception;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UpdateTaskActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use ErrorResponseTestingTrait;
    use HttpRequestTestingTrait;

    private TaskCreator $taskCreator;
    private TaskRepository $taskRepository;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(static::$kernel);

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskRepository = static::getContainer()->get(TaskRepository::class);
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
    public function testUnauthorizedRequestsAreNotAllowed(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $response = $this->sendPatchRequest(sprintf('/api/v1/tasks/%s', $task->getId()->asString()), null, ['note' => 'some-note'], false);
        $this->assertUnauthorizedError($response);
    }

    public function testItReturnsErrorIfTaskDoesNotExist(): void
    {
        $nonExistingTaskId = new TaskId('12345');
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $response = $this->sendUpdateTaskRequest($nonExistingTaskId, $user);
        $this->assertNotFoundError(
            $response,
            sprintf('Task with ID "%s" does not exist', $nonExistingTaskId->asString())
        );
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testTaskNoteOfSubmittedTaskCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt);

        foreach ($submittedTasks as $i => $task) {
            $newNote = sprintf('some-new-note-%d', $i);
            self::assertNotEquals($newNote, $task->getNote());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['note' => $newNote]);
            $this->assertForbiddenErrorWithTranslation(
                $response,
                sprintf('Task with ID "%s" is already scored and submitted', $task->getId()->asString()),
                'The scoring task ID:%s is already scored and submitted.',
                [$task->getId()->asString()]
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getNote(), $taskFromDb->getNote());
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testTaskNoteOfTaskAssignedToOtherUserCannotBeUpdated(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($tasksAssignedToOtherUser as $i => $task) {
            $newNote = sprintf('some-new-note-%d', $i);
            self::assertNotEquals($newNote, $task->getNote());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user1, ['note' => $newNote]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getNote(), $taskFromDb->getNote());
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testNoteOfUnassignedTasksCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $unassignedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($unassignedTasks as $i => $task) {
            $newNote = sprintf('some-new-note-%d', $i);
            self::assertNotEquals($newNote, $task->getNote());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['note' => $newNote]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getNote(), $taskFromDb->getNote());
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testBookmarkedStateOfSubmittedTaskCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt);

        foreach ($submittedTasks as $i => $task) {
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['bookmarked' => true]);
            $this->assertForbiddenError(
                $response,
                sprintf('Task with ID "%s" is already scored and submitted', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertEquals($task->isBookmarked(), $taskFromDb->isBookmarked());
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testBookmarkedStateOfTaskAssignedToOtherUserCannotBeUpdated(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($tasksAssignedToOtherUser as $i => $task) {
            $response = $this->sendUpdateTaskRequest($task->getId(), $user1, ['bookmarked' => true]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertEquals($task->isBookmarked(), $taskFromDb->isBookmarked());
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testBookmarkedStateOfUnassignedTasksCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $unassignedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($unassignedTasks as $i => $task) {
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['bookmarked' => true]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertEquals($task->isBookmarked(), $taskFromDb->isBookmarked());
        }
    }

    /**
     * @throws Exception
     */
    public function testScoresOfSubmittedTasksCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->createSessionTokenForUser($user);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt);

        foreach ($submittedTasks as $task) {
            $payload = $this->prepareUpdateScoresPayload($task);
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['outcomeDeclarations' => $payload]);
            $this->assertForbiddenError(
                $response,
                sprintf('Task with ID "%s" is already scored and submitted', $task->getId()->asString())
            );

            // ensure scores are not changed
            $taskFromDb = $this->taskRepository->find($task->getId());
            $this->assertTaskScoresAreEqual($taskFromDb, $task);
        }
    }

    /**
     * @throws Exception
     */
    public function testTaskScoresOfTasksBelongingToOtherUserCannotBeUpdated(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $this->createSessionTokenForUser($user1);
        $sessionToken2 = $this->createSessionTokenForUser($user2);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->setTargetUser($user2);
        $this->taskCreator->setSessionTokenId($sessionToken2->getId()->asString());
        $tasksAssignedToOtherUser = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt);

        foreach ($tasksAssignedToOtherUser as $task) {
            $payload = $this->prepareUpdateScoresPayload($task);
            $response = $this->sendUpdateTaskRequest($task->getId(), $user1, ['outcomeDeclarations' => $payload]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            // ensure actual database values are not updated
            $taskFromDb = $this->taskRepository->find($task->getId());
            $this->assertTaskScoresAreEqual($taskFromDb, $task);
        }
    }

    /**
     * @throws Exception
     */
    public function testTaskScoresOfUnassignedTasksCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $this->createSessionTokenForUser($user);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator->setTargetUser(null);
        $this->taskCreator->setSessionTokenId(null);
        $unassignedTasks = $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt);

        foreach ($unassignedTasks as $task) {
            $payload = $this->prepareUpdateScoresPayload($task);
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['outcomeDeclarations' => $payload]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            // ensure actual database values are not updated
            $taskFromDb = $this->taskRepository->find($task->getId());
            $this->assertTaskScoresAreEqual($taskFromDb, $task);
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testTaskHighlightsOfSubmittedTaskCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt);

        foreach ($submittedTasks as $i => $task) {
            $newHighlights = [['highlighted' => true, 'groupId' => $i]];
            self::assertNotEquals($newHighlights, $task->getHighlights());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['highlights' => $newHighlights]);
            $this->assertForbiddenError(
                $response,
                sprintf('Task with ID "%s" is already scored and submitted', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getHighlights(), $taskFromDb->getHighlights());
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testTaskHighlightsOfTaskAssignedToOtherUserCannotBeUpdated(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($tasksAssignedToOtherUser as $i => $task) {
            $newHighlights = [['highlighted' => true, 'groupId' => $i]];
            self::assertNotEquals($newHighlights, $task->getHighlights());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user1, ['highlights' => $newHighlights]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getHighlights(), $taskFromDb->getHighlights());
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testHighlightsOfUnassignedTasksCannotBeUpdated(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $unassignedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($unassignedTasks as $i => $task) {
            $newHighlights = [['highlighted' => true, 'groupId' => $i]];
            self::assertNotEquals($newHighlights, $task->getHighlights());
            $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['highlights' => $newHighlights]);
            $this->assertForbiddenError(
                $response,
                sprintf('User is not authorized to update task with ID "%s"', $task->getId()->asString())
            );

            $taskFromDb = $this->taskRepository->find($task->getId());
            self::assertSame($task->getHighlights(), $taskFromDb->getHighlights());
        }
    }

    private function assertTaskScoresAreEqual(Task $task1, Task $task2): void
    {
        foreach ($task1->getTaskScores() as $task1Score) {
            foreach ($task2->getTaskScores() as $task2Score) {
                if ($task2Score->getId() === $task1Score->getId()) {
                    self::assertSame($task2Score->getValue(), $task1Score->getValue());
                    continue 2;
                }
            }
            self::fail(
                sprintf(
                    'TaskScore with ID %s of task %s was not found in the other task',
                    $task1Score->getId(),
                    $task1->getId()->asString()
                )
            );
        }
    }

    /**
     * @throws Exception
     */
    private function prepareUpdateScoresPayload(Task $task): array
    {
        $payloads = [];
        $item = $task->getItemAttempt()->getItem();

        foreach ($item->getOutcomeDeclarations() as $outcomeDeclaration) {
            $taskScore = $task->getScoreByOutcomeDeclaration($outcomeDeclaration);

            $payloads[] = [
                'taskScoreId' => $taskScore?->getId(),
                'outcomeDeclarationId' => $outcomeDeclaration->getId(),
                'qtiIdentifier' => $outcomeDeclaration->getQtiIdentifier(),
                'value' => random_int(
                    $outcomeDeclaration->getMinimumValue(),
                    $outcomeDeclaration->getMaximumValue()
                ),
            ];
        }

        return $payloads;
    }

    private function assertResponseContainsTaskData(Response $response, Task $task): void
    {
        $item = $task->getItemAttempt()->getItem();

        $taskData = json_decode($response->getContent(), true);
        self::assertSame($task->getId()->asString(), $taskData['id']);
        self::assertSame($task->getStatus(), $taskData['status']);
        self::assertSame($task->getNote(), $taskData['note']);
        self::assertSame($task->isBookmarked(), $taskData['bookmarked']);
        self::assertSame($task->getHighlights(), $taskData['highlights']);
        self::assertSame(
            array_map(
                static function (OutcomeDeclaration $outcomeDeclaration) use ($task) {
                    $score = $task->getScoreByOutcomeDeclaration($outcomeDeclaration);

                    return [
                        'id' => $outcomeDeclaration->getQtiIdentifier(),
                        'interpretation' => $outcomeDeclaration->getInterpretation(),
                        'longInterpretation' => $outcomeDeclaration->getLongInterpretation(),
                        'minimumValue' => $outcomeDeclaration->getMinimumValue(),
                        'maximumValue' => $outcomeDeclaration->getMaximumValue(),
                        'value' => $score?->getValue(),
                    ];
                },
                $item->getOutcomeDeclarations()->toArray()
            ),
            $taskData['outcomeDeclarations']
        );
        self::assertSame(['title' => $item->getDelivery()->getTestTitle()], $taskData['test']);
        self::assertSame(['qtiIdentifier' => $item->getQtiIdentifier(),'title' => $item->getTitle()], $taskData['item']);
        self::assertIsArray($taskData['ltiItemPreviewerLink']);
    }

    private function sendUpdateTaskRequest(TaskId $taskId, ?User $user = null, array $payload = []): Response
    {
        return $this->sendPatchRequest(sprintf('/api/v1/tasks/%s', $taskId->asString()), $user, $payload);
    }

    private function createSessionTokenForUser(User $user, string $tenantId = 'tenant-1'): SessionToken
    {
        return $this->sessionTokenCreator->create($user, ['tenantId' => $tenantId]);
    }
}
