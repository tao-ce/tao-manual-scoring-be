<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Action\Lti;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\Message\Event\SessionTokenCreatedEvent;
use App\Factory\MessageFactory;
use App\Lti\Service\LtiTasksCreator;
use App\MessageHandler\Command\CreateLtiTasksCommandHandler;
use App\MessageHandler\Event\SessionTokenCreatedEventSubscriber;
use App\Model\Delivery;
use App\Repository\ItemAttemptRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Repository\TestAttemptRepository;
use App\Service\Task\TaskCreator;
use App\Service\Task\TaskSorter;
use App\Service\Task\TaskUpdater;
use App\Tests\Redis\RedisCallCollector;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Sql\SqlQueryCollector;
use App\Tests\Traits\DatabaseTestingTrait;
use App\Tests\Traits\SqlCountingTrait;
use DateTime;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class Lti1p3LaunchActionTest extends KernelTestCase
{
    use SqlCountingTrait;
    use DatabaseTestingTrait;

    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private SessionTokenCreator $sessionTokenCreator;
    private SessionTokenCreatedEventSubscriber $sessionTokenCreatedEventSubscriber;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $container = static::getContainer();
        $this->itemCreator = $container->get(ItemCreator::class);
        $this->itemAttemptCreator = $container->get(ItemAttemptCreator::class);
        $this->sessionTokenCreator = $container->get(SessionTokenCreator::class);

        /** @var SessionTokenRepository $sessionTokenRepository */
        $sessionTokenRepository = $container->get(SessionTokenRepository::class);
        /** @var ItemAttemptRepository $itemAttemptRepository */
        $itemAttemptRepository = $container->get(ItemAttemptRepository::class);
        /** @var TestAttemptRepository $testAttemptRepository */
        $testAttemptRepository = $container->get(TestAttemptRepository::class);
        /** @var TaskRepository $taskRepository */
        $taskRepository = $container->get(TaskRepository::class);
        /** @var TaskCreator $taskCreator */
        $taskCreator = $container->get(TaskCreator::class);
        /** @var TaskUpdater $taskUpdater */
        $taskUpdater = $container->get(TaskUpdater::class);
        /** @var TaskSorter $taskSorter */
        $taskSorter = $container->get(TaskSorter::class);
        /** @var LoggerInterface $logger */
        $logger = $container->get(LoggerInterface::class);
        /** @var Connection $connection */
        $connection = $container->get(Connection::class);

        // Dummy bus used only inside the command handler when it dispatches events.
        $dummyBus = new MessageBus([]);

        $createLtiTasksHandler = new CreateLtiTasksCommandHandler(
            $sessionTokenRepository,
            $itemAttemptRepository,
            $testAttemptRepository,
            $taskRepository,
            $taskCreator,
            $taskUpdater,
            $taskSorter,
            $dummyBus,
            $connection,
            $logger,
        );

        // In-memory bus that will execute CreateLtiTasksCommand synchronously, without transports.
        $inMemoryBus = new MessageBus([
            new HandleMessageMiddleware(
                new HandlersLocator([
                    CreateLtiTasksCommand::class => [$createLtiTasksHandler],
                ])
            ),
        ]);

        /** @var LtiTasksCreator $ltiTasksCreator */
        $ltiTasksCreator = $container->get(LtiTasksCreator::class);
        /** @var MessageFactory $messageFactory */
        $messageFactory = $container->get(MessageFactory::class);

        $this->sessionTokenCreatedEventSubscriber = new SessionTokenCreatedEventSubscriber(
            $sessionTokenRepository,
            $taskRepository,
            $ltiTasksCreator,
            $inMemoryBus,
            $messageFactory,
            $logger,
        );
    }

    /**
     * @dataProvider itemAttemptCountsProvider
     */
    public function testLtiLaunchTaskCreationForNItemAttempts(int $itemAttemptCount): void
    {
        $userId = 'lti-user';
        $tenantId = 'tenant-1';

        $sessionToken = $this->seedSessionAndItemAttempts($userId, $tenantId, $itemAttemptCount);

        $event = new SessionTokenCreatedEvent($sessionToken->getId());
        $this->sessionTokenCreatedEventSubscriber->cleanup($event);
        $this->sessionTokenCreatedEventSubscriber->createLtiTasks($event);

        $taskRepository = $this->entityManager->getRepository(Task::class);
        $tasks = $taskRepository->findBy(['userId' => $userId]);

        self::assertNotEmpty($tasks);
    }

    public function itemAttemptCountsProvider(): array
    {
        return [
            '1 item attempt' => [1],
            '5 item attempts' => [5],
            '10 item attempts' => [10],
            '50 item attempts' => [50],
        ];
    }

    private function seedSessionAndItemAttempts(string $userId, string $tenantId, int $count): SessionToken
    {
        SqlQueryCollector::pause();
        RedisCallCollector::pause();

        $deliveryExecutionIds = [];

        for ($i = 0; $i < $count; $i++) {
            $delivery = new Delivery(
                sprintf('delivery-%d', $i),
                'test-title',
                sprintf('test-qti-%d', $i),
                new DateTime(),
                $tenantId
            );

            $item = $this->itemCreator->createItem($delivery);
            $deliveryExecutionId = sprintf('delivery-exec-%d', $i);
            $this->itemAttemptCreator->createItemAttempt($item, $userId, $deliveryExecutionId);
            $deliveryExecutionIds[] = $deliveryExecutionId;
        }

        $user = new User($userId, [User::ROLE_LTI_USER]);
        $sessionToken = $this->sessionTokenCreator->create(
            $user,
            [
                'tenantId' => $tenantId,
                'deliveryExecutionIds' => $deliveryExecutionIds,
            ]
        );

        SqlQueryCollector::resume();
        RedisCallCollector::resume();

        return $sessionToken;
    }
}

