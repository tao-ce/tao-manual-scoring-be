<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\Delivery;
use App\Domain\Entity\Item;
use App\Factory\Exception\FactoryException;

class ItemFactory
{
    private string $categoryPrefix;

    public function __construct(string $categoryPrefix)
    {
        $this->categoryPrefix = $categoryPrefix;
    }

    public function create(
        string $qtiIdentifier,
        string $title,
        Delivery $delivery,
        ?string $locale = null,
        ?array $categories = null,
        int $orderNumber = 0
    ): Item {
        if ('' === $qtiIdentifier) {
            throw FactoryException::unableToCreate(
                Item::class,
                'QTI identifier cannot be empty'
            );
        }

        $item = new Item(
            $qtiIdentifier,
            $title,
            $delivery->getTaoDeliveryId(),
            $delivery->getTestTitle(),
            $delivery->getTestQtiIdentifier(),
            $delivery->getReceivedAt(),
            $delivery->getTenantId(),
            $locale,
            $orderNumber
        );

        // TODO: what should happen if there is no any category at all?
        if ($categories) {
            [
                'category' => $mainCategory,
                'discardedCategories' => $discardedCategories,
            ] = $this->groupCategories($categories);

            $item
                ->setCategory($mainCategory)
                ->setDiscardedCategories($discardedCategories);
        }

        return $item;
    }

    private function groupCategories(array $categories): array
    {
        $groupedCategories = [
            'category' => null,
            'discardedCategories' => [],
        ];

        if (empty($categories)) {
            return $groupedCategories;
        }

        natsort($categories);

        $groupedCategories['discardedCategories'] = array_values($categories);

        $scoringCategories = $this->getScoringCategories($categories);

        if ($scoringCategories) {
            $groupedCategories['category'] = array_shift($scoringCategories);
            $groupedCategories['discardedCategories'] = array_values(array_diff($categories, [$groupedCategories['category']]));
        }

        return $groupedCategories;
    }

    private function getScoringCategories(array $categories): array
    {
        return array_filter($categories, function (string $category): bool {
            return str_starts_with($category, $this->categoryPrefix);
        });
    }
}
