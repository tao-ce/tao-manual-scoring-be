<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Task;

use App\Domain\Entity\Item;
use App\Domain\Entity\OutcomeDeclaration;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\TaskRepository;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\OutcomeDeclaration\OutcomeDeclarationsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\SystemUsersFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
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
    private EnrollmentCreator $enrollmentCreator;
    private DeliveryToScoringProjectLinker $deliveryToScoringProjectLinker;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(static::$kernel);

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskRepository = static::getContainer()->get(TaskRepository::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);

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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring', $enrollment);

        $response = $this->sendUpdateTaskRequest($task->getId(), null, ['note' => 'some-note']);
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment2),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment2)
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment2),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment2)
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

        foreach ($submittedTasks as $i => $task) {
            $payload = $this->prepareUpdateScoresPayload($itemAttempt->getItem());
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment2),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment2)
        );

        foreach ($tasksAssignedToOtherUser as $i => $task) {
            $payload = $this->prepareUpdateScoresPayload($itemAttempt->getItem());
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
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $unassignedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt)
        );

        foreach ($unassignedTasks as $i => $task) {
            $payload = $this->prepareUpdateScoresPayload($itemAttempt->getItem());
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $submittedTasks = $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasksAssignedToOtherUser = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment2),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment2)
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

    /**
     * @throws Exception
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
        $payload = $this->prepareUpdateScoresPayload($itemAttempt->getItem());

        $response = $this->sendUpdateTaskRequest($task->getId(), $user, ['outcomeDeclarations' => $payload]);

        $this->assertConflictError($response, 'The linked scoring project is inactive');
    }

    private function assertTaskScoresAreEqual(Task $task1, Task $task2): void
    {
        foreach ($task1->getScores() as $task1Score) {
            foreach ($task2->getScores() as $task2Score) {
                if ($task2Score->getId() === $task1Score->getId()) {
                    self::assertSame($task2Score->getValue(), $task1Score->getValue());
                    continue 2;
                }
            }
            self::fail(
                sprintf(
                    'Task with ID %s of task %s was not updated',
                    $task1Score->getId()->asString(),
                    $task1->getId()->asString()
                )
            );
        }
    }

    /**
     * @throws Exception
     */
    private function prepareUpdateScoresPayload(Item $item): array
    {
        return array_map(
            static function (OutcomeDeclaration $outcomeDeclaration) {
                return [
                    'id' => $outcomeDeclaration->getQtiIdentifier(),
                    'value' => random_int(
                        $outcomeDeclaration->getMinimumValue(),
                        $outcomeDeclaration->getMaximumValue()
                    ),
                ];
            },
            $item->getOutcomeDeclarations()->toArray()
        );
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

    private function sendUpdateTaskRequest(TaskId $taskId, User $user = null, array $payload = []): Response
    {
        return $this->sendPatchRequest(sprintf('/api/v1/tasks/%s', $taskId->asString()), $user, $payload);
    }
}
