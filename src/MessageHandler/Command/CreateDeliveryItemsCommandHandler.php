<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Factory\DeliveryFactory;
use App\Repository\ItemRepository;
use App\Service\Item\DeliveryItemsCreator;
use Doctrine\DBAL\Connection;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateDeliveryCommand;
use Psr\Log\LoggerInterface;

readonly class CreateDeliveryItemsCommandHandler extends AbstractCommandHandler
{
    public function __construct(
        private DeliveryItemsCreator   $itemsCreator,
        private DeliveryFactory        $deliveryFactory,
        private ItemRepository         $itemRepository,
        Connection                              $connection,
        LoggerInterface                         $logger
    ) {
        parent::__construct($connection, $logger);
    }

    /** @param CreateDeliveryCommand $message */
    public function handleMessage($message): void
    {
        if(ScoringEngineNameInterface::NAME_MANUAL !== $message->getEngineName()){
            $this->logger->debug(
                sprintf(
                    'Message handling skipped - unsupported engine name: %s',
                    $message->getEngineName()
                )
            );
            
            return;
        }

        $cnt = $this->itemRepository->countAllByTaoDeliveryId($message->getDeliveryId(), $message->getTenantId());

        if ($cnt > 0) {
            $this->logger->debug(
                sprintf(
                    'Delivery with Id %s was already processed with %d items',
                    $message->getEngineName(),
                    $cnt
                )
            );

            return;
        }

        $delivery = $this->deliveryFactory->create(
            $message->getDeliveryId(),
            $message->getTestTitle(),
            $message->getTestQtiIdentifier(),
            $message->getReceivedAt(),
            $message->getTenantId()
        );

        $this->itemsCreator->createFromArray($message->getItems(), $delivery);
    }
}
