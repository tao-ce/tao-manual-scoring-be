<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\Message\Event\LtiTasksCreatedEvent;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\ORMException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

final readonly class LtiTasksCreatedEventHandler implements MessageHandlerInterface
{
    public function __construct(
        private TaskRepository $taskRepository,
        private SessionTokenRepository $sessionTokenRepository,
        private LoggerInterface $logger
    ) { }

    public function __invoke(LtiTasksCreatedEvent $event): void
    {
        try {
            $sessionToken = $this->sessionTokenRepository->findById(
                $event->getSessionTokenId()
            );

        }  catch (SessionTokenNotFoundException $exception) {
            $this->logger->error('Session Token not found', ['exception' => $exception]);
            throw new UnrecoverableMessageHandlingException();
        }

        try {
            $task = $this->getFirstTask($sessionToken);
            $internalId = $task->getItemAttempt() ? $task->getItem()->getId()->asString() : $task->getTest()->getId()->asString();
            $sessionToken->appendData([
                'taskId' => $task->getId()->asString(),
                //TODO: refactor key name together with frontend to be internalItemId instead of internalDeliveryId
                'internalDeliveryId' => $internalId,
            ]);

            $this->sessionTokenRepository->persist($sessionToken);
            $this->sessionTokenRepository->flush();
        } catch (TaskNotFoundException $exception) {
            $this->logger->error(
                sprintf(
                    'No tasks found for the Session Token with ID `%s`',
                    $sessionToken->getId()->asString()
                ),
                ['exception' => $exception]
            );
        } catch (ORMException $exception) {
            $this->logger->error('Unable to update Session Token', ['exception' => $exception]);
        }
    }

    private function getFirstTask(SessionToken $sessionToken): Task
    {
        if ($sessionToken->isScoringModeItem()) {
            return $this->taskRepository->findFirstUnscoredItemTaskForSessionId($sessionToken->getId());
        }

        if ($sessionToken->isScoringModeTest()) {
            return $this->taskRepository->findFirstUnscoredTestTaskForSessionId($sessionToken->getId());
        }

        //This means its scoringMode: all
        try {
            return $this->taskRepository->findFirstUnscoredItemTaskForSessionId($sessionToken->getId());
        } catch (TaskNotFoundException $exception) {
            return $this->taskRepository->findFirstUnscoredTestTaskForSessionId($sessionToken->getId());
        }
    }
}
