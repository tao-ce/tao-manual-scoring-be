<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\TestAttempt;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\Exception\TestAttemptNotFoundException;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Repository\TestAttemptRepository;
use App\Service\ItemAttempt\ItemAttemptCreator;
use App\Service\TestAttempt\TestAttemptCreator;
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
        private TestAttemptRepository $testAttemptRepository,
        private ItemAttemptCreator $itemAttemptCreator,
        private TestAttemptCreator $testAttemptCreator,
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

        $this->ensureItemResponsesWereNotProcessedBefore($message->getDeliveryExecutionId(), $message->getAttempt());
        $this->ensureTestResponsesWereNotProcessedBefore($message->getDeliveryExecutionId(), $message->getAttempt());

        //TODO: for now we only support either test or item
        if (!empty($message->getTestResponse())) {
            $testAttempt = $this->createTestAttempt($message);

            $this->logger->debug(
                sprintf(
                    '[T:%s] Successfully created test attempt for DeliveryExecutionId %s with test identifier %s',
                    $message->getTenantId(),
                    $message->getDeliveryExecutionId(),
                    $testAttempt->getTest()->getTestQtiIdentifier()
                )
            );
        } else {
            $itemAttemptCollection = $this->createItemAttemptCollection($message);

            $this->logger->debug(
                sprintf(
                    '[T:%s] Successfully created %s item attempts for DeliveryExecutionId %s',
                    $message->getTenantId(),
                    $itemAttemptCollection->count(),
                    $message->getDeliveryExecutionId(),
                )
            );
        }

        $this->dispatchDeliveryExecutionScorableEvent($message->getTenantId(), $message->getDeliveryExecutionId());
    }

    private function ensureItemResponsesWereNotProcessedBefore(string $taoDeliveryExecutionId, int $attempt): void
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

    private function ensureTestResponsesWereNotProcessedBefore(string $taoDeliveryExecutionId, int $attempt): void
    {
        try {
            $this->testAttemptRepository->findByTaoDeliveryExecutionId($taoDeliveryExecutionId, $attempt);
        } catch (TestAttemptNotFoundException $exception) {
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

    private function createTestAttempt(
        CreateResponsesCommand $message
    ): TestAttempt {
        try {
            $testAttempt = $this->testAttemptCreator
                ->create(
                    $message->getDeliveryExecutionId(),
                    $message->getAttempt(),
                    $message->getTestTakerId(),
                    $message->getTestResponse(),
                    $message->getDeliveryId(),
                    $message->getTenantId(),
                    $message->getLocale(),
                );
        } catch (Throwable $exception) {
            $errorMessage = sprintf(
                '[T:%s] Error happened during Test Attempt creation: %s',
                $message->getTenantId(),
                $exception->getMessage()
            );

            $this->logger->error($errorMessage);
            throw new UnrecoverableMessageHandlingException($errorMessage);
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] Test Attempt created from Delivery with ID %s and Delivery Execution with TAO ID "%s attempt %s"',
                $message->getTenantId(),
                $message->getDeliveryId(),
                $message->getDeliveryExecutionId(),
                $message->getAttempt()
            )
        );

        return $testAttempt;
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
