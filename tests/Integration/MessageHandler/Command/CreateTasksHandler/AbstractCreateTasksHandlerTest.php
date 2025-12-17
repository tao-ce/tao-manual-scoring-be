<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command\CreateTasksHandler;

use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Message\Command\CreateTasksCommand;
use App\Domain\ValueObject\Id\DeliveryId;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;

abstract class AbstractCreateTasksHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private MessageBus $messageBus;

    protected DeliveryToScoringProjectLinker $deliveryLinker;

    protected EnrollmentCreator $enrollmentCreator;

    protected ItemAttemptCreator $itemAttemptCreator;

    protected TaskCreator $taskCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get(MessageBusInterface::class);
        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(DeliveriesFixture::class);
        $this->executeFixtures();
    }

    public function testItThrowsExceptionIfDeliveryWithSpecifiedIdDoesNotExist(): void
    {
        $this->expectException(HandlerFailedException::class);

        $tenantId = 'tenant-1';
        $nonExistingDeliveryId = new DeliveryId('12345');
        $this->expectExceptionMessage(
            sprintf(
                'Delivery with ID "%s" does not exist at tenant "%s"',
                $nonExistingDeliveryId->asString(),
                $tenantId
            )
        );

        $this->fireCommand($tenantId, $nonExistingDeliveryId);
    }

    protected function fireCommand(string $tenantId, DeliveryId $deliveryId, array $itemAttempts = []): void
    {
        $itemAttemptIds = array_map(static function (ItemAttempt $itemAttempt) {
            return $itemAttempt->getId();
        }, $itemAttempts);

        $message = new CreateTasksCommand($tenantId, $deliveryId, $itemAttemptIds);
        $this->messageBus->dispatch($message);
    }

    /**
     * @return Task[]
     */
    protected function findAllTasksInDb(): array
    {
        return $this->entityManager->getRepository(Task::class)->findAll();
    }

    protected function countTasksByEnrollment(Enrollment $enrollment): int
    {
        return array_reduce(
            $this->findAllTasksInDb(),
            static function (int $carry, Task $task) use ($enrollment) {
                $taskEnrollment = $task->getEnrollment();

                if ($taskEnrollment && $taskEnrollment->getId() === $enrollment->getId()) {
                    $carry++;
                }

                return $carry;
            },
            0
        );
    }
}
