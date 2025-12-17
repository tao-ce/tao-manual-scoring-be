<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ItemAttempt;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Factory\ItemAttemptFactory;
use App\Repository\ItemAttemptRepository;
use App\Repository\ItemRepository;

readonly class ItemAttemptCreator
{
    public function __construct(
        private ItemAttemptFactory    $itemAttemptFactory,
        private ItemAttemptRepository $itemAttemptRepository,
        private ItemRepository        $itemRepository,
        private ItemAttemptUpdater   $itemAttemptUpdater,
    ) { }

    public function create(
        string $deliveryExecutionId,
        int $attempt,
        string $testTakerId,
        ?string $testTakerGroupId,
        array $responses,
        string $taoDeliveryId,
        string $tenantId,
        ?string $locale
    ): ItemAttemptCollection {

        $itemAttempts = [];
        $itemsCollection = $this->itemRepository->findByTaoDeliveryIdTenantAndLocale($taoDeliveryId, $tenantId, $locale);

        $this->itemAttemptUpdater->updatePreviousItemAttemptsToNotCurrent(
            $deliveryExecutionId,
            $attempt
        );

        foreach ($itemsCollection as $item) {
            if ($this->validateItemResponse($responses, $item)) {
                $itemAttempts[] = $this->createItemAttempt(
                    $deliveryExecutionId,
                    $attempt,
                    $testTakerId,
                    $testTakerGroupId,
                    $item
                );
            }
        }

        return new ItemAttemptCollection($itemAttempts);
    }

    private function validateItemResponse(array $responses, Item $item): bool
    {
        return isset($responses[$item->getQtiIdentifier()]);
    }

    private function createItemAttempt(
        string $deliveryExecutionId,
        int $attempt,
        string $testTakerId,
        ?string $testTakerGroupId,
        Item $item
    ): ItemAttempt {
        $itemAttempt = $this->itemAttemptFactory->createItemAttempt(
            $deliveryExecutionId,
            $attempt,
            $testTakerId,
            $item,
            $testTakerGroupId
        );

        $itemAttempt->setCurrent(true);
        
        $this->itemAttemptRepository->persist($itemAttempt);
        $this->itemAttemptRepository->flush();

        return $itemAttempt;
    }
}
