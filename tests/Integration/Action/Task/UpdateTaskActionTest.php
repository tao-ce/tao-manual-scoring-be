<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Action\Task;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\TaskType;
use App\Model\Delivery;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Redis\RedisCallCollector;
use App\Tests\Sql\SqlQueryCollector;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\HttpRequestTestingTrait;
use App\Tests\Traits\JwtTestingTrait;
use App\Tests\Traits\SqlCountingTrait;
use App\Lti\Generator\LtiLinkGeneratorInterface;
use App\Lti\Generator\LtiLinkGeneratorRegistry;
use App\Lti\Model\LtiLink;
use App\Service\Log\ActivityLoggerService;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UpdateTaskActionTest extends WebTestCase
{
    use DatabaseTestingTrait;
    use HttpRequestTestingTrait;
    use JwtTestingTrait;
    use SqlCountingTrait;

    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->setUpDatabase(self::$kernel);

        $container = self::getContainer();
        $cancelledMonitor = $this->createMock(\App\Service\Task\CancelledTask\CancelledTasksMonitor::class);
        $cancelledMonitor->method('fromTask')->willReturn(null);
        $container->set(\App\Service\Task\CancelledTask\CancelledTasksMonitor::class, $cancelledMonitor);

        $mockLtiGenerator = $this->createMock(LtiLinkGeneratorInterface::class);
        $mockLtiGenerator->method('isSatisfiedBy')->with('DeliverSolar')->willReturn(true);
        $mockLtiGenerator->method('generate')->willReturn(new LtiLink('http://example.com', [], 'scorer-1', false));
        $container->set(LtiLinkGeneratorRegistry::class, new LtiLinkGeneratorRegistry([$mockLtiGenerator]));

        $activityLoggerService = $this->createMock(ActivityLoggerService::class);
        $container->set(ActivityLoggerService::class, $activityLoggerService);

        $this->itemCreator = $container->get(ItemCreator::class);
        $this->itemAttemptCreator = $container->get(ItemAttemptCreator::class);
        $this->sessionTokenCreator = $container->get(SessionTokenCreator::class);
    }

    /**
     * @dataProvider taskCountsProvider
     */
    public function testUpdateTaskReturnsOkWithNAssigneeTasks(int $taskCount): void
    {
        $userId = 'lti-user';
        $tenantId = 'tenant-1';
        $this->testTenantId = $tenantId;
        $tasks = $this->seedScoredTasks($userId, $tenantId, $taskCount);

        $taskToUpdate = $tasks[0];
        $user = new User($userId, [User::ROLE_LTI_USER]);
        $response = $this->sendPatchRequest(
            sprintf('/api/v1/tasks/%s', $taskToUpdate->getId()->asString()),
            $user,
            ['note' => 'updated-note']
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode((string) $response->getContent(), true);
        self::assertArrayHasKey('data', $data);
        self::assertArrayHasKey('id', $data['data']);
        self::assertSame($taskToUpdate->getId()->asString(), $data['data']['id']);
        self::assertSame('updated-note', $data['data']['note'] ?? null);
    }

    public function taskCountsProvider(): array
    {
        return [
            '1 task' => [1],
            '5 tasks' => [5],
            '10 tasks' => [10],
            '50 tasks' => [50],
        ];
    }

    /**
     * @return Task[]
     */
    private function seedScoredTasks(string $userId, string $tenantId, int $count): array
    {
        SqlQueryCollector::pause();

        $sessionToken = $this->sessionTokenCreator->create(
            new User($userId, [User::ROLE_LTI_USER]),
            ['tenantId' => $tenantId]
        );

        $delivery = new Delivery(
            'delivery-1',
            'test-title',
            'test-qti-1',
            new DateTime(),
            $tenantId
        );
        $item = $this->itemCreator->createItem($delivery);
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item, $userId, 'delivery-exec-1');

        $tasks = [];
        for ($i = 0; $i < $count; $i++) {
            $task = new Task(TaskType::scoring(), $userId, $sessionToken->getId()->asString());
            $task->setItemAttempt($itemAttempt);
            $task->setStatus($i === 0 ? Task::STATUS_UNSCORED : Task::STATUS_SCORED);
            if ($i !== 0) {
                $task->setScoredAt(new \DateTimeImmutable());
            }
            $task->setTaskScores($this->buildTaskScores($i));
            $this->entityManager->persist($task);
            $tasks[] = $task;
        }
        $this->entityManager->flush();

        SqlQueryCollector::resume();
        RedisCallCollector::resume();

        return $tasks;
    }

    private function buildTaskScores(int $index): TaskScoreCollection
    {
        $outcomeDeclaration = new OutcomeDeclaration(
            sprintf('outcome-%d', $index),
            sprintf('QTI-%d', $index),
            0,
            1
        );
        $taskScore = new TaskScore(sprintf('score-%d', $index), $outcomeDeclaration);
        $taskScore->setValue(0);
        $scores = new TaskScoreCollection();
        $scores->add($taskScore);
        return $scores;
    }
}
