<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Service\ItemAttempt\ItemAttemptCreator;
use Doctrine\DBAL\Connection;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use OAT\Library\GraderMessengerBridge\Message\Event\DeliveryExecutionReadyForScoringEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

readonly class CreateResponsesCommandHandler extends AbstractCommandHandler
{
    public function __construct(
        private ItemAttemptRepository $itemAttemptRepository,
        private ItemAttemptCreator $itemAttemptCreator,
        private MessageBusInterface $messageBus,
        Connection $connection,
        LoggerInterface $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /** @param CreateResponsesCommand $message */
    public function handleMessage($message): void
    {
        if(ScoringEngineNameInterface::NAME_MANUAL !== $message->getEngineName()){
            $this->logger->debug(
                sprintf('Message handling skipped - unsupported engine name: %s', $message->getEngineName())
            );
        
            return;
        }

        $this->ensureResponsesWereNotProcessedBefore($message->getDeliveryExecutionId(), $message->getAttempt());
        $itemAttemptCollection = $this->createItemAttemptCollection($message);

        $this->logger->debug(
            sprintf(
                '[T:%s] Successfully created %s item attempts for DeliveryExecutionId %s',
                $message->getTenantId(),
                $itemAttemptCollection->count(),
                $message->getDeliveryExecutionId(),
            )
        );

        $this->dispatchDeliveryExecutionScorableEvent($message->getTenantId(), $message->getDeliveryExecutionId());
    }


    private function ensureResponsesWereNotProcessedBefore(string $taoDeliveryExecutionId, int $attempt): void
    {
        try {
            $this->itemAttemptRepository->findAllByTaoDeliveryExecutionId($taoDeliveryExecutionId, $attempt);
        } catch (ItemAttemptNotFoundException $exception) {
            return;
        }

        $errorMessage = sprintf(
            'Attempt of duplicate processing attempt %s of delivery execution with TAO ID "%s"',
            $attempt,
            $taoDeliveryExecutionId
        );

        $this->logger->error($errorMessage);

        throw new UnrecoverableMessageHandlingException($errorMessage);
    }

    private function createItemAttemptCollection(
        CreateResponsesCommand $message
    ): ItemAttemptCollection {
        try {
            $itemAttemptCollection = $this->itemAttemptCreator
                ->create(
                    $message->getDeliveryExecutionId(),
                    $message->getAttempt(),
                    $message->getTestTakerId(),
                    $message->getTestTakerGroupId(),
                    $message->getResponses(),
                    $message->getDeliveryId(),
                    $message->getTenantId(),
                    $message->getLocale(),
                );
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Error happened during Item Attempt entities creation: %s',
                $message->getTenantId(),
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);
            throw new UnrecoverableMessageHandlingException($errorMessage);
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] %d Item Attempts are created from Delivery with ID %s and Delivery Execution with TAO ID "%s attempt %s"',
                $message->getTenantId(),
                $itemAttemptCollection->count(),
                $message->getDeliveryId(),
                $message->getDeliveryExecutionId(),
                $message->getAttempt()
            )
        );

        return $itemAttemptCollection;
    }

    private function dispatchDeliveryExecutionScorableEvent(string $tenantId, string $deliveryExecutionId): void
    {
        $this->messageBus->dispatch(
            new DeliveryExecutionReadyForScoringEvent(
                $tenantId,
                ScoringEngineNameInterface::NAME_MANUAL,
                $deliveryExecutionId,
                TaskType::scoring()->toRole()
            )
        );

        $this->logger->debug(
            sprintf(
                '[T:%s] DeliveryExecutionReadyForScoringEvent dispatched for delivery execution %s',
                $tenantId,
                $deliveryExecutionId
            )
        );
    }
}
