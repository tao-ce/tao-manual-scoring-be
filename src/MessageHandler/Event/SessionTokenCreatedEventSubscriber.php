<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Event;

use App\Domain\Entity\SessionToken;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\Message\Event\SessionTokenCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Factory\MessageFactory;
use App\Lti\Exception\LtiTasksCreatorException;
use App\Lti\Payload\Processor\Exception\ValueObject\LtiPayloadProcessorErrorCode;
use App\Lti\Service\LtiTasksCreator;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageSubscriberInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class SessionTokenCreatedEventSubscriber implements MessageSubscriberInterface
{
    public function __construct(
        private SessionTokenRepository $sessionTokenRepository,
        private TaskRepository $taskRepository,
        private LtiTasksCreator $ltiTasksCreator,
        private MessageBusInterface $messageBus,
        private MessageFactory $messageFactory,
        private LoggerInterface $logger,
    ) { }

    public static function getHandledMessages(): iterable
    {
        yield SessionTokenCreatedEvent::class => ['method' => 'cleanup', 'priority' => 256];
        yield SessionTokenCreatedEvent::class => ['method' => 'createLtiTasks', 'priority' => 0];
    }

    public function cleanup(SessionTokenCreatedEvent $event): void
    {
        $sessionToken = $this->getSessionToken($event->getSessionTokenId());

        $userId = $sessionToken->getUserId();

        if (!$userId) {
            $this->logger->debug('Session token is not assigned to any user. Skipping cleanup.');

            return;
        }

        $this->sessionTokenRepository
            ->deleteAllTokensFromUserExcept($userId, $sessionToken->getId());

        $this->taskRepository
            ->unassignAllFromTheUser($userId);
    }

    public function createLtiTasks(SessionTokenCreatedEvent $event): void
    {
        $sessionToken = $this->getSessionToken($event->getSessionTokenId());

        $errors = $sessionToken->getErrors();
        if (!empty($errors)) {
            $this->logger->debug(
                'Session token contains errors. Skipping assignment.',
                ['errors' => $errors]
            );

            return;
        }

        if (!$sessionToken->getUserId()) {
            $this->logger->debug('Session token is not assigned to any user. Skipping assigment.');

            return;
        }

        try {
            $command = $this->ltiTasksCreator->createFromSessionToken($sessionToken);
        } catch (LtiTasksCreatorException $ltiTasksCreatorException) {
            $this->logger->error($ltiTasksCreatorException->getMessage());

            $sessionToken->appendError(
                false,
                $ltiTasksCreatorException->getLtiPayloadProcessorErrorCode() ?? 'N/A',
                $ltiTasksCreatorException->getMessage()
            );
            $this->sessionTokenRepository->persist($sessionToken);
            $this->sessionTokenRepository->flush();

            return;
        }

        $this->messageBus->dispatch(
            $this->messageFactory->create($command)
        );
    }

    /** @throws UnrecoverableMessageHandlingException */
    private function getSessionToken(SessionTokenId $sessionTokenId): SessionToken
    {
        try {
            return $this->sessionTokenRepository->findById($sessionTokenId);
        } catch (SessionTokenNotFoundException $exception) {
            $this->logger->error($exception->getMessage());

            throw new UnrecoverableMessageHandlingException();
        }
    }
}
