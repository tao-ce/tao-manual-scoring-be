<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Item;

use App\Model\Delivery;
use App\Domain\Entity\Item;
use App\Factory\ItemFactory;
use App\Repository\ItemRepository;
use App\Service\OutcomeDeclaration\OutcomeDeclarationsCreator;

class DeliveryItemsCreator
{
    public function __construct(
        private readonly ItemFactory $itemFactory,
        private readonly ItemRepository $itemRepository,
        private readonly OutcomeDeclarationsCreator $outcomeDeclarationsCreator
    ) { }

    public function createFromArray(array $rawItems, Delivery $delivery): void
    {
        $itemPosition = 0;

        foreach ($rawItems as $itemData) {
            $this->createItemWithOutcomeDeclaration(
                $itemData, $delivery, $itemPosition
            );

            $itemPosition++;
        }

        $this->itemRepository->flush();
    }

    private function createItemWithOutcomeDeclaration(array $itemData, Delivery $delivery, int $orderNumber): void
    {
        $item = $this->createItem(
            $itemData['qtiIdentifier'],
            $itemData['title'],
            $delivery,
            $itemData['locale'],
            $itemData['categories'],
            $orderNumber
        );

        $this->outcomeDeclarationsCreator->createFromArray(
            $itemData['outcomeDeclarations'],
            $item
        );
    }

    private function createItem(
        string $qtiIdentifier,
        string $title,
        Delivery $delivery,
        ?string $locale,
        array $categories,
        int $orderNumber
    ): Item {
        $item =  $this->itemFactory->create(
            $qtiIdentifier,
            $title,
            $delivery,
            $locale,
            $categories,
            $orderNumber
        );

        $this->itemRepository->persist($item);

        return $item;
    }
}
