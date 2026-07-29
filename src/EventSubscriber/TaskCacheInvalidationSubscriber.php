<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Domain\Entity\Task;
use App\Generator\DoctrineQueryCacheKeyGenerator;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;

class TaskCacheInvalidationSubscriber implements EventSubscriber
{
    private DoctrineQueryCacheKeyGenerator $cacheKeyGenerator;

    public function __construct(
        DoctrineQueryCacheKeyGenerator $cacheKeyGenerator
    ) {
        $this->cacheKeyGenerator = $cacheKeyGenerator;
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::onFlush,
        ];
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getEntityManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        $scheduledEntityChanges = [
            'insert' => $unitOfWork->getScheduledEntityInsertions(),
            'update' => $unitOfWork->getScheduledEntityUpdates(),
            'delete' => $unitOfWork->getScheduledEntityDeletions(),
        ];

        foreach ($scheduledEntityChanges as $entities) {
            foreach ($entities as $entity) {
                if ($entity instanceof Task) {
                    $userId = $entity->getUserId();

                    $this->clearTaskListResultCacheForUser(
                        $entityManager,
                        '' !== $userId ? $userId : null
                    );
                }

            }
        }
    }

    private function clearTaskListResultCacheForUser(
        EntityManagerInterface $entityManager,
        ?string $userId = null
    ): void {
        $resultCacheImplementation = $entityManager
            ->getConfiguration()
            ->getResultCacheImpl();

        $resultCacheImplementation?->delete(
            $this->cacheKeyGenerator->generate(
                'TaskRepository',
                'getOrderedTasksForUser',
                $userId ?? 'unassigned'
            )
        );
    }
}
