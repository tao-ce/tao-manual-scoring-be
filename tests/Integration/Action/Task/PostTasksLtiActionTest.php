<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Action\Task;

use App\Action\Task\PostTasksLtiAction;
use App\Domain\Entity\User;
use App\Repository\SessionTokenRepository;
use App\Responder\SerializerResponder;
use App\Service\Log\ActivityLoggerService;
use App\Service\Task\CancelledTask\CancelledTasksMonitor;
use App\Service\Task\TaskSubmitter;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\TaskType;
use App\Model\Delivery;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Repository\TaskRepository;
use App\Tests\Redis\RedisCallCollector;
use App\Tests\Sql\SqlQueryCollector;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Validator\Exception\RequestValidationException;
use App\Validator\Task\PostTaskRequestValidator;
use DateTime;
use DateTimeImmutable;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Tests\Traits\SqlCountingTrait;

final class PostTasksLtiActionTest extends KernelTestCase
{
    use SqlCountingTrait;

    use DatabaseTestingTrait;

    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private SessionTokenCreator $sessionTokenCreator;
    private ActivityLoggerService $activityLoggerService;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->setUpDatabase($kernel);

        $container = self::getContainer();
        $this->itemCreator = $container->get(ItemCreator::class);
        $this->itemAttemptCreator = $container->get(ItemAttemptCreator::class);
        $this->sessionTokenCreator = $container->get(SessionTokenCreator::class);
        $this->activityLoggerService = $this->createMock(ActivityLoggerService::class);

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus
            ->method('dispatch')
            ->willReturn(new Envelope(new \stdClass()));
        $container->set(MessageBusInterface::class, $messageBus);
    }

    /**
     * @dataProvider taskCountsProvider
     */
    public function testSubmitReturnsAcceptedResponse(int $taskCount): void
    {
        $userId = 'lti-user';
        $tenantId = 'tenant-1';
        $this->seedScoredTasks($userId, $tenantId, $taskCount);

        $validator = self::getContainer()->get(PostTaskRequestValidator::class);
        $responder = self::getContainer()->get(SerializerResponder::class);
        $taskSubmitter = self::getContainer()->get(TaskSubmitter::class);
        $cancelledTasksMonitor = $this->createCancelledTasksMonitor();
        $sessionTokenRepository = self::getContainer()->get(SessionTokenRepository::class);

        $request = $this->createRequest(['taskType' => 'scoring', 'currentTask' => '123']);

        $action = new PostTasksLtiAction(
            $validator,
            $responder,
            $taskSubmitter,
            $cancelledTasksMonitor,
            $this->activityLoggerService,
            $sessionTokenRepository
        );
        $user = new User($userId, [User::ROLE_LTI_USER]);

        $response = $action($user, $request, $tenantId);

        $taskRepository = self::getContainer()->get(TaskRepository::class);
        $submittedTasks = $taskRepository->findBy(['userId' => $userId, 'status' => Task::STATUS_SUBMITTED]);

        self::assertSame(Response::HTTP_ACCEPTED, $response->getStatusCode());
        self::assertCount($taskCount, $submittedTasks);
    }

    public function testMissingTaskTypeThrowsValidationException(): void
    {
        $validator = self::getContainer()->get(PostTaskRequestValidator::class);
        $responder = self::getContainer()->get(SerializerResponder::class);

        $taskSubmitter = self::getContainer()->get(TaskSubmitter::class);
        $cancelledTasksMonitor = $this->createCancelledTasksMonitor();
        $sessionTokenRepository = self::getContainer()->get(SessionTokenRepository::class);

        $request = $this->createRequest(['currentTask' => '123']);

        $action = new PostTasksLtiAction(
            $validator,
            $responder,
            $taskSubmitter,
            $cancelledTasksMonitor,
            $this->activityLoggerService,
            $sessionTokenRepository
        );
        $user = new User('lti-user', [User::ROLE_LTI_USER]);

        $this->expectException(RequestValidationException::class);

        $action($user, $request, 'tenant-1');
    }

    private function createRequest(array $payload): Request
    {
        return Request::create(
            '/api/v1/tasks-lti-submit',
            'POST',
            [],
            [],
            [],
            [],
            json_encode($payload, JSON_THROW_ON_ERROR)
        );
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

    private function createCancelledTasksMonitor(): CancelledTasksMonitor
    {
        $cancelledTasksMonitor = $this->createMock(CancelledTasksMonitor::class);
        $cancelledTasksMonitor
            ->expects(self::once())
            ->method('fromRequest')
            ->willReturn(null);

        return $cancelledTasksMonitor;
    }

    private function seedScoredTasks(string $userId, string $tenantId, int $count): void
    {
        SqlQueryCollector::pause();
        RedisCallCollector::pause();

        $delivery = new Delivery(
            'delivery-1',
            'test-title',
            'test-qti-1',
            new DateTime(),
            $tenantId
        );

        $user = new User($userId, [User::ROLE_LTI_USER]);
        $sessionToken = $this->sessionTokenCreator->create($user, ['tenantId' => $tenantId]);
        $sessionTokenId = $sessionToken->getId()->asString();

        $item = $this->itemCreator->createItem($delivery);
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item, $userId, 'delivery-exec-1');

        for ($i = 0; $i < $count; $i++) {
            $task = new Task(TaskType::scoring(), $userId, $sessionTokenId);
            $task->setItemAttempt($itemAttempt);
            $task->setStatus(Task::STATUS_SCORED);
            $task->setScoredAt(new DateTimeImmutable());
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
        $taskScore->setValue(1);

        $scores = new TaskScoreCollection();
        $scores->add($taskScore);

        return $scores;
    }
}
