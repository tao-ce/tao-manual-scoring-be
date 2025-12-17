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
use App\Repository\TaskRepository;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\OutcomeDeclaration\OutcomeDeclarationsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ScoringViolationCreator;
use App\Tests\Service\Entity\SerialIdGenerator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\ErrorResponseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class GetTasksActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use ErrorResponseTestingTrait;
    use HttpRequestTestingTrait;

    private TaskCreator $taskCreator;
    private DeliveryToScoringProjectLinker $deliveryLinker;
    private TaskRepository $taskRepository;
    private EnrollmentCreator $enrollmentCreator;
    private ScoringViolationCreator $scoringViolationCreator;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->setUpDatabase(static::$kernel);

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskCreator->setIdGenerator(new SerialIdGenerator(2));
        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->taskRepository = static::getContainer()->get(TaskRepository::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->scoringViolationCreator = static::getContainer()->get(ScoringViolationCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->addFixture(OutcomeDeclarationsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @dataProvider taskResultDataProvider
     * @throws ReflectionException
     */
    public function testItProperlyReturnsTasksForUserOfTenant1(
        array $queryParams,
        array $expectedIds,
        array $expectedMetaParams
    ): void {
        $user = $this->prepareTasks();

        $response = $this->sendGetTasksRequest($queryParams, $user);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $tasksData = $this->parseRequest($response, $queryParams, $expectedMetaParams);

        $this->assertTaskListConsistOfIds($tasksData, $expectedIds);

        foreach ($tasksData as $tasksDatum) {
            $this->assertTaskProperlySerializedAsListItem($tasksDatum);
        }
    }

    public function taskResultDataProvider(): array
    {

        return [
            'regular-list-of-tasks-limited-by-doctrine' => [
                [],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'first-3-tasks' => [
                ['limit' => 3],
                ['01', '02', '03'],
                ['numTotal' => 18],
            ],
            'override-default-limit' => [
                ['limit' => 15],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '14', '15'],
                ['numTotal' => 18],
            ],
            '3-tasks-starting-from-4th' => [
                ['limit' => 3, 'offset' => 4],
                ['05', '06', '07'],
                ['numTotal' => 18],
            ],
            'starting-from-6th' => [
                ['offset' => 5],
                ['06', '07', '08', '09', '10', '11', '12', '13', '14', '15'],
                ['numTotal' => 18],
            ],
            'unscored' => [
                ['status' => 'unscored'],
                ['01', '02', '03', '10', '11', '12'],
                ['numTotal' => 6],
            ],
            'scored' => [
                ['status' => 'scored'],
                ['04', '05', '06', '13', '14', '15'],
                ['numTotal' => 6],
            ],
            'submitted' => [
                ['status' => 'submitted'],
                ['07', '08', '09', '16', '17', '18'],
                ['numTotal' => 6],
            ],
            'unscored-and-scored' => [
                ['status' => 'unscored,scored'],
                ['01', '02', '03', '04', '05', '06', '10', '11', '12', '13'],
                ['numTotal' => 12],
            ],
            'unscored-and-scored-limit-2' => [
                ['status' => 'unscored,scored', 'limit' => 2],
                ['01', '02'],
                ['numTotal' => 12],
            ],
            'scored-and-submitted' => [
                ['status' => 'scored,submitted'],
                ['04', '05', '06', '07', '08', '09', '13', '14', '15', '16'],
                ['numTotal' => 12],
            ],
            'unscored-and-submitted' => [
                ['status' => 'unscored,submitted'],
                ['01', '02', '03', '07', '08', '09', '10', '11', '12', '16'],
                ['numTotal' => 12],
            ],
            'filter-by-item-id-1' => [
                ['itemId' => ItemsFixture::getQtiIdentifierFromReference(ItemsFixture::T1_D1_ITEM_1_REF)],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09'],
                ['numTotal' => 9],
            ],
            'filter-by-item-id-3' => [
                ['itemId' => ItemsFixture::getQtiIdentifierFromReference(ItemsFixture::T1_D2_ITEM_3_REF)],
                ['10', '11', '12', '13', '14', '15', '16', '17', '18'],
                ['numTotal' => 9],
            ],
            'filter-by-delivery-id' => [
                ['deliveryId' => 't1-delivery-1'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09'],
                ['numTotal' => 9],
            ],
            'filter-by-another-tenant-delivery-id' => [
                ['deliveryId' => 'someDeliveryId'],
                [],
                ['numTotal' => 0],
            ],
            'id-asc' => [
                ['sortedBy' => 'id'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'id-desc' => [
                ['sortedBy' => '-id'],
                ['18', '17', '16', '15', '14', '13', '12', '11', '10', '09'],
                ['numTotal' => 18],
            ],
            'scored-at-asc' => [
                ['sortedBy' => 'scoredAt'],
                ['01', '02', '03', '10', '11', '12', '04', '05', '06', '07'],
                ['numTotal' => 18],
            ],
            'scored-at-desc' => [
                ['sortedBy' => '-scoredAt'],
                ['18', '17', '16', '15', '14', '13', '09', '08', '07', '06'],
                ['numTotal' => 18],
            ],
            'delivery-id-asc' => [
                ['sortedBy' => 'deliveryId'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'delivery-id-desc' => [
                ['sortedBy' => '-deliveryId'],
                ['10', '11', '12', '13', '14', '15', '16', '17', '18', '01'],
                ['numTotal' => 18],
            ],
            'item-id-asc' => [
                ['sortedBy' => 'itemId'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'item-id-desc' => [
                ['sortedBy' => '-itemId'],
                ['10', '11', '12', '13', '14', '15', '16', '17', '18', '01'],
                ['numTotal' => 18],
            ],
            'delivery-execution-id-asc' => [
                ['sortedBy' => 'deliveryExecutionId'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'delivery-execution-id-desc' => [
                ['sortedBy' => '-deliveryExecutionId'],
                ['10', '11', '12', '13', '14', '15', '16', '17', '18', '01'],
                ['numTotal' => 18],
            ],
            'order-number-asc' => [
                ['sortedBy' => 'orderNumber'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['numTotal' => 18],
            ],
            'order-number-desc' => [
                ['sortedBy' => '-orderNumber'],
                ['18', '17', '16', '15', '14', '13', '12', '11', '10', '09'],
                ['numTotal' => 18],
            ],
            'scoring-tasks-only' => [
                ['type' => 'scoring'],
                ['01', '02', '03', '04', '05', '06', '07', '08', '09'],
                ['numTotal' => 9],
            ],
            'review-tasks-only' => [
                ['type' => 'review'],
                ['10', '11', '12', '13', '14', '15', '16', '17', '18'],
                ['numTotal' => 9],
            ],
            'review-tasks-only-order-scoredAt' => [
                ['type' => 'review', 'sortedBy' => '-scoredAt'],
                ['18', '17', '16', '15', '14', '13', '10', '11', '12'],
                ['numTotal' => 9],
            ],
        ];
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testItReturnsBookmarkedTasks(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $tasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment)
        );

        $bookmarkedTasks = array_filter(
            $tasks,
            static function (Task $task) {
                return $task->isBookmarked();
            }
        );

        $queryParams = ['bookmarked' => 'true', 'limit' => 20];
        $response = $this->sendGetTasksRequest($queryParams, $user);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $tasksData = $this->parseRequest($response, $queryParams, ['numTotal' => count($bookmarkedTasks)]);
        $this->assertTaskListConsistOfIds(
            $tasksData,
            array_map(
                static function (Task $task) {
                    return $task->getId();
                },
                $bookmarkedTasks
            )
        );

        foreach ($tasksData as $tasksDatum) {
            $this->assertTaskProperlySerializedAsListItem($tasksDatum);
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testItReturnsNonBookmarkedTasks(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $this->deliveryLinker->linkDelivery($itemAttempt->getItem()->getDelivery(), $scoringProject);

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $tasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment)
        );

        $nonBookmarkedTasks = array_filter(
            $tasks,
            static function (Task $task) {
                return !$task->isBookmarked();
            }
        );

        $queryParams = ['bookmarked' => 'false', 'limit' => 20];
        $response = $this->sendGetTasksRequest($queryParams, $user);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $tasksData = $this->parseRequest($response, $queryParams, ['numTotal' => count($nonBookmarkedTasks)]);
        $this->assertTaskListConsistOfIds(
            $tasksData,
            array_map(
                static function (Task $task) {
                    return $task->getId()->asString();
                },
                $nonBookmarkedTasks
            )
        );

        foreach ($tasksData as $tasksDatum) {
            $this->assertTaskProperlySerializedAsListItem($tasksDatum);
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testUnauthorizedRequestsAreNotAllowed(): void
    {
        $this->prepareTasks();
        $response = $this->sendGetTasksRequest();
        $this->assertUnauthorizedError($response);
    }

    /**
     * @throws ReflectionException
     */
    public function testItReturnsScoringViolation(): void
    {
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $reporter = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF);
        $enrollmentScorer = $this->enrollmentCreator->enrollUser($user1, $scoringProject);
        $enrollmentReviewer = $this->enrollmentCreator->enrollUser($reporter, $scoringProject, 'criterion', 'reviewer');

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $this->deliveryLinker->linkDelivery($itemAttempt1->getItem()->getDelivery(), $scoringProject);
        $scoringTasks = $this->taskCreator->createTasksOfEachStatus(1, $itemAttempt1, $enrollmentScorer);
        //$this->taskCreator->createTasksOfEachStatus(1, $itemAttempt1, $enrollmentReviewer, 'review');

        $reviewTask = $this->taskCreator->createTask($itemAttempt1, 'review', $enrollmentReviewer);

        // since all scoring tasks related to the same item, getting one of them is enough
        $submittedScoringTask = current(
            array_filter(
                $scoringTasks,
                static function (Task $task): bool {
                    return 'submitted' === $task->getStatus();
                }
            )
        );

        $this->scoringViolationCreator->create(
            $submittedScoringTask->getItem(),
            $submittedScoringTask->getEnrollment()->getUser(),
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            'violation note'
        );

        $response = $this->sendGetTasksRequest(['type' => 'review'], $reporter);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);

        $id = $reviewTask->getId()->asString();
        self::assertArrayHasKey('_meta', $data);
        self::assertArrayHasKey('linkedTasks', $data['_meta']);
        self::assertArrayHasKey($id, $data['_meta']['linkedTasks']);
        self::assertNotEmpty($data['_meta']['linkedTasks'][$id]);
        self::assertArrayHasKey('scoringViolation', $data['_meta']['linkedTasks'][$id][0]);
        self::assertArrayHasKey(
            'description',
            $data['_meta']['linkedTasks'][$id][0]['scoringViolation']
        );
        self::assertEquals(
            'violation note',
            $data['_meta']['linkedTasks'][$id][0]['scoringViolation']['description']
        );
    }

    /**
     * Creates following task structure:
     *
     * tenant-1:
     *   user-1:
     *     itemAttempt-1 (item-1, delivery-1):
     *       unscored:   1  2  3
     *       scored:     4  5  6
     *       submitted:  7  8  9
     *     itemAttempt-4 (item-3, delivery-2):
     *       unscored:  10 11 12
     *       scored:    13 14 15
     *       submitted: 16 17 18
     *  user-2:
     *     itemAttempt-1 (item-1, delivery-1):
     *       unscored:  19 20 21
     *       scored:    22 23 24
     *       submitted: 25 26 27
     *     itemAttempt-4 (item-3, delivery-2):
     *       unscored:  28 29 30
     *       scored:    31 32 33
     *       submitted: 34 35 36
     *   unassigned:
     *     itemAttempt-4 (item-3, delivery-2):
     *       unscored:  37 38 39
     *       scored:    40 41 42
     *       submitted: 43 44 45
     *
     * @throws ReflectionException
     */
    private function prepareTasks(): User
    {
        self::assertEmpty($this->taskRepository->findAll());

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment1 = $this->enrollmentCreator->enrollUser($user1, $scoringProject);

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $this->deliveryLinker->linkDelivery($itemAttempt1->getItem()->getDelivery(), $scoringProject);
        $this->taskCreator->createTasksOfEachStatus(3, $itemAttempt1, $enrollment1);

        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I3_ITEM_ATTEMPT_1_REF);
        $this->deliveryLinker->linkDelivery($itemAttempt2->getItem()->getDelivery(), $scoringProject);
        $this->taskCreator->createTasksOfEachStatus(3, $itemAttempt2, $enrollment1, 'review');

        // some trash tasks to ensure they are not included
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);
        $this->taskCreator->createTasksOfEachStatus(3, $itemAttempt1, $enrollment2);
        $this->taskCreator->createTasksOfEachStatus(3, $itemAttempt2, $enrollment2);
        $this->taskCreator->createTasksOfEachStatus(3, $itemAttempt1); // unassigned

        return $user1;
    }

    private function sendGetTasksRequest(array $queryParams = [], User $user = null): Response
    {
        $queryString = count($queryParams) ? '?' . http_build_query($queryParams) : '';

        return $this->sendGetRequest(sprintf('/api/v1/tasks%s', $queryString), $user);
    }

    private function assertTaskListConsistOfIds(array $tasks, array $expectedIds): void
    {
        $expectedIds = array_unique($expectedIds);

        self::assertCount(count($expectedIds), $tasks, 'num of ids and tasks are equal');

        $actualIds = array_column($tasks, 'id');
        foreach ($expectedIds as $i => $expectedId) {
            self::assertSame($expectedId, $actualIds[$i], "task at index $i has ID $expectedId");
        }
    }

    private function assertTaskProperlySerializedAsListItem(array $data): void
    {
        self::assertArrayHasKey('id', $data);

        /** @var Task $task */
        $task = $this->taskRepository->find($data['id']);

        $outcomeDeclarations = array_map(
            static function (OutcomeDeclaration $outcomeDeclaration) use ($task) {
                $score = $task->getScoreByOutcomeDeclaration($outcomeDeclaration);

                return [
                    'taskScoreId' => null,
                    'outcomeDeclarationId' => substr($outcomeDeclaration->getQtiIdentifier(), 14), // todo: fix test
                    'qtiIdentifier' => $outcomeDeclaration->getQtiIdentifier(),
                    'interpretation' => $outcomeDeclaration->getInterpretation(),
                    'longInterpretation' => $outcomeDeclaration->getLongInterpretation(),
                    'minimumValue' => $outcomeDeclaration->getMinimumValue(),
                    'maximumValue' => $outcomeDeclaration->getMaximumValue(),
                    'value' => $score?->getValue(),
                ];
            },
            $task->getItemAttempt()->getItem()->getOutcomeDeclarations()->toArray()
        );

        self::assertSame($task->getNote(), $data['note']);
        self::assertSame($task->isBookmarked(), $data['bookmarked']);
        self::assertSame($task->getItemId(), $data['itemId']);
        self::assertSame($outcomeDeclarations, $data['outcomeDeclarations']);

        self::assertSame(
            [
                'value' => array_reduce(
                    $outcomeDeclarations,
                    static function (int $carry, array $outcomeDeclaration) {
                        return $carry + (int)$outcomeDeclaration['value'];
                    },
                    0
                ),
                'maximumValue' => array_reduce(
                    $outcomeDeclarations,
                    static function (int $carry, array $outcomeDeclaration) {
                        return $carry + (int)$outcomeDeclaration['maximumValue'];
                    },
                    0
                ),
            ],
            $data['totalScore']
        );
    }

    private function parseRequest(Response $response, array $queryParams, array $expectedMetaParams): array
    {
        $data = json_decode($response->getContent(), true);

        $limit = $queryParams['limit'] ?? 0;
        $offset = $queryParams['offset'] ?? 0;

        self::assertArrayHasKey('_pagination', $data);
        self::assertSame($limit, $data['_pagination']['limit']);
        self::assertSame($offset, $data['_pagination']['offset']);

        foreach ($expectedMetaParams as $name => $value) {
            self::assertArrayHasKey($name, $data['_pagination']);
            self::assertSame($value, $data['_pagination'][$name]);
        }

        self::assertArrayHasKey('data', $data);
        self::assertIsArray($data['data']);

        return $data['data'];
    }
}
