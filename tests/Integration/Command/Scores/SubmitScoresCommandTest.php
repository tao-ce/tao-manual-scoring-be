<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Command\Scores;

use App\Command\Scores\SubmitScoresCommand;
use App\Repository\ItemAttemptRepository;
use App\Service\Task\TaskSubmitter;
use App\Tests\Sql\SqlQueryCollector;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use App\Tests\Traits\SqlCountingTrait;

final class SubmitScoresCommandTest extends KernelTestCase
{
    use SqlCountingTrait;

    use DatabaseTestingTrait;

    private TaskSubmitter|MockObject $taskSubmitter;
    private ItemAttemptRepository|MockObject $itemAttemptRepository;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->setUpDatabase($kernel);

        $this->taskSubmitter = $this->createMock(TaskSubmitter::class);
        $this->itemAttemptRepository = $this->createMock(ItemAttemptRepository::class);

        $container = self::getContainer();
        $container->set(TaskSubmitter::class, $this->taskSubmitter);
    }

    public function testFailsWithInvalidTaskType(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'taskType' => 'invalid',
            '--deliveryExecutionIds' => ['exec-1'],
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('Invalid task type provided', $commandTester->getDisplay());
    }

    public function testFailsWhenNoOptionsProvided(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('At least one option is required', $commandTester->getDisplay());
    }

    public function testFailsWhenBothOptionsProvided(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryExecutionIds' => ['exec-1'],
            '--deliveryIds' => ['delivery-1'],
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('Only one option is allowed', $commandTester->getDisplay());
    }

    public function testSubmitsDeliveryExecutionIds(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $this->taskSubmitter
            ->expects(self::exactly(2))
            ->method('submitTasksByDeliveryExecutionId')
            ->withConsecutive(
                ['exec-1', 'scoring'],
                ['exec-2', 'scoring']
            );

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryExecutionIds' => ['exec-1', 'exec-2'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString('Successfully sent scores related to 2 deliveryExecutions', $commandTester->getDisplay());
    }

    public function testSubmitsDeliveryExecutionIdsForPriority(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $this->taskSubmitter
            ->expects(self::once())
            ->method('submitTasksByDeliveryExecutionId')
            ->with('exec-1', null);

        $exitCode = $commandTester->execute([
            'taskType' => 'priority',
            '--deliveryExecutionIds' => ['exec-1'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
    }

    public function testSubmitsDeliveryIds(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $this->itemAttemptRepository
            ->expects(self::exactly(2))
            ->method('getAllTaoDeliveryExecutionIdsByDeliveryId')
            ->withConsecutive(['delivery-1'], ['delivery-2'])
            ->willReturnOnConsecutiveCalls(['exec-1'], ['exec-2', 'exec-3']);

        $this->taskSubmitter
            ->expects(self::exactly(3))
            ->method('submitTasksByDeliveryExecutionId')
            ->withConsecutive(
                ['exec-1', 'review'],
                ['exec-2', 'review'],
                ['exec-3', 'review']
            );

        $exitCode = $commandTester->execute([
            'taskType' => 'review',
            '--deliveryIds' => ['delivery-1', 'delivery-2'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString('Successfully sent scores related to 3 deliveryExecutions', $commandTester->getDisplay());
    }

    public function testCountsSqlQueriesWhenExecutingCommand(): void
    {
        $registry = self::getContainer()->get(ManagerRegistry::class);
        $sqlCountingRepository = new class($registry) extends ItemAttemptRepository {
            public function getAllTaoDeliveryExecutionIdsByDeliveryId(string $deliveryId): array
            {
                $this->getEntityManager()->getConnection()->executeQuery('SELECT 1');

                return ['exec-1'];
            }
        };

        $this->setCommandService($sqlCountingRepository);

        $commandTester = $this->createCommandTester();

        $before = SqlQueryCollector::getCountsByTest()[__METHOD__] ?? 0;

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryIds' => ['delivery-1'],
        ]);

        $after = SqlQueryCollector::getCountsByTest()[__METHOD__] ?? 0;

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertGreaterThan($before, $after, 'Expected SQL queries to be executed by the command.');
    }

    public function testSubmitsDeliveryIdsForTenTasks(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $executionIds = $this->buildExecutionIds(10);

        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('getAllTaoDeliveryExecutionIdsByDeliveryId')
            ->with('delivery-1')
            ->willReturn($executionIds);

        $seen = [];
        $this->taskSubmitter
            ->expects(self::exactly(10))
            ->method('submitTasksByDeliveryExecutionId')
            ->willReturnCallback(function (string $id, ?string $type) use (&$seen): void {
                $seen[] = [$id, $type];
            });

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryIds' => ['delivery-1'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame($executionIds, array_column($seen, 0));
        self::assertSame(array_fill(0, 10, 'scoring'), array_column($seen, 1));
    }

    public function testSubmitsDeliveryIdsForFiveTasks(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $executionIds = $this->buildExecutionIds(5);

        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('getAllTaoDeliveryExecutionIdsByDeliveryId')
            ->with('delivery-1')
            ->willReturn($executionIds);

        $seen = [];
        $this->taskSubmitter
            ->expects(self::exactly(5))
            ->method('submitTasksByDeliveryExecutionId')
            ->willReturnCallback(function (string $id, ?string $type) use (&$seen): void {
                $seen[] = [$id, $type];
            });

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryIds' => ['delivery-1'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame($executionIds, array_column($seen, 0));
        self::assertSame(array_fill(0, 5, 'scoring'), array_column($seen, 1));
    }

    public function testSubmitsDeliveryIdsForFiftyTasks(): void
    {
        $this->setCommandService($this->itemAttemptRepository);
        $commandTester = $this->createCommandTester();

        $executionIds = $this->buildExecutionIds(50);

        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('getAllTaoDeliveryExecutionIdsByDeliveryId')
            ->with('delivery-1')
            ->willReturn($executionIds);

        $seen = [];
        $this->taskSubmitter
            ->expects(self::exactly(50))
            ->method('submitTasksByDeliveryExecutionId')
            ->willReturnCallback(function (string $id, ?string $type) use (&$seen): void {
                $seen[] = [$id, $type];
            });

        $exitCode = $commandTester->execute([
            'taskType' => 'scoring',
            '--deliveryIds' => ['delivery-1'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame($executionIds, array_column($seen, 0));
        self::assertSame(array_fill(0, 50, 'scoring'), array_column($seen, 1));
    }

    private function createCommandTester(): CommandTester
    {
        $command = self::getContainer()->get(SubmitScoresCommand::class);

        $application = new Application(self::$kernel);
        $application->add($command);

        return new CommandTester($application->find(SubmitScoresCommand::NAME));
    }

    private function setCommandService(ItemAttemptRepository $repository): void
    {
        self::getContainer()->set(
            SubmitScoresCommand::class,
            new SubmitScoresCommand($this->taskSubmitter, $repository)
        );
    }

    /**
     * @return string[]
     */
    private function buildExecutionIds(int $count): array
    {
        return array_map(
            static fn (int $index): string => sprintf('exec-%d', $index),
            range(1, $count)
        );
    }
}
