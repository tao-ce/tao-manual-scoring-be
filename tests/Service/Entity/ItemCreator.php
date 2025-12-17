<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;

class ItemCreator extends AbstractEntityCreator
{
    const QTI_IDENTIFIER = 'item-qti-identifier';
    private const ITEM_TITLE = 'item-title';

    public function createItem(Delivery $delivery, ?string $category = null): Item
    {
        $item = new Item(self::QTI_IDENTIFIER, self::ITEM_TITLE, $delivery);

        if ($category) {
            $item->setCategory($category);
        }

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }
}
