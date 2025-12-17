<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\Item;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;

class ItemCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(Item::class, $elements);
    }

    /**
     * @return string[]
     */
    public function getCategories(): array
    {
        $categories = [];

        /** @var Item $item */
        foreach ($this as $item) {
            $categories[] = $item->getCategory();
        }

        return array_unique(array_filter($categories));
    }

    public function getOutcomeDeclarations(): OutcomeDeclarationCollection
    {
        $outcomeDeclarations = new OutcomeDeclarationCollection();

        /** @var Item $item */
        foreach ($this as $item) {
            foreach ($item->getOutcomeDeclarations() as $outcomeDeclaration) {
                if ($outcomeDeclarations->contains($outcomeDeclaration)) {
                    continue;
                }

                $outcomeDeclarations->add($outcomeDeclaration);
            }
        }

        return $outcomeDeclarations;
    }

    public function getSortByOrderNumberAscending(): ItemCollection
    {
        $items = $this->getValues();

        usort($items, static function (Item $firstItem, Item $secondItem): int {
            return $firstItem->getOrderNumber() <=> $secondItem->getOrderNumber();
        });

        return new ItemCollection($items);
    }

    /**
     * @return string[]
     */
    public function getTaoDeliveryIds(): array
    {
        return array_map(
            static function (Item $item): string {
                return $item->getTaoDeliveryId();
            },
            $this->toArray()
        );
    }
}
