<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Action\Delivery;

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
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class GetDeliveriesLtiActionTest extends WebTestCase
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
        $cancelledMonitor->method('fromRequest')->willReturn(null);
        $container->set(\App\Service\Task\CancelledTask\CancelledTasksMonitor::class, $cancelledMonitor);

        $this->itemCreator = $container->get(ItemCreator::class);
        $this->itemAttemptCreator = $container->get(ItemAttemptCreator::class);
        $this->sessionTokenCreator = $container->get(SessionTokenCreator::class);
    }

    /**
     * @dataProvider itemCountsProvider
     */
    public function testGetDeliveriesLtiReturnsOkWithNItems(int $itemCount): void
    {
        $userId = 'lti-user';
        $tenantId = 'tenant-1';
        $this->testTenantId = $tenantId;
        $this->seedItemsWithTasks($userId, $tenantId, $itemCount);

        $user = new User($userId, [User::ROLE_LTI_USER]);
        $response = $this->sendGetRequest('/api/v1/deliveries-lti', $user);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $data = json_decode((string) $response->getContent(), true);
        self::assertArrayHasKey('data', $data);
        self::assertArrayHasKey('items', $data['data']);
        self::assertCount($itemCount, $data['data']['items']);
    }

    public function itemCountsProvider(): array
    {
        return [
            '1 item' => [1],
            '5 items' => [5],
            '10 items' => [10],
            '50 items' => [50],
        ];
    }

    private function seedItemsWithTasks(string $userId, string $tenantId, int $count): void
    {
        SqlQueryCollector::pause();
        RedisCallCollector::pause();

        $sessionToken = $this->sessionTokenCreator->create(
            new User($userId, [User::ROLE_LTI_USER]),
            ['tenantId' => $tenantId]
        );

        for ($i = 0; $i < $count; $i++) {
            $delivery = new Delivery(
                sprintf('delivery-%d', $i),
                'test-title',
                sprintf('test-qti-%d', $i),
                new DateTime(),
                $tenantId
            );
            $item = $this->itemCreator->createItem($delivery, sprintf('category-%d', $i));

            $itemAttempt = $this->itemAttemptCreator->createItemAttempt(
                $item,
                $userId,
                sprintf('delivery-exec-%d', $i)
            );

            $task = new Task(TaskType::scoring(), $userId, $sessionToken->getId()->asString());
            $task->setItemAttempt($itemAttempt);
            $task->setStatus(Task::STATUS_UNSCORED);
            $task->setTaskScores($this->buildTaskScores($i));
            $this->entityManager->persist($task);
        }
        $this->entityManager->flush();

        SqlQueryCollector::resume();
        RedisCallCollector::resume();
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
