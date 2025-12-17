<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\ValueObject\Id\ItemAttemptId;

class ItemAttemptCollection extends StrictCollection
{
    public function __construct(iterable $elements = [])
    {
        parent::__construct(ItemAttempt::class, $elements);
    }

    /**
     * @return ItemAttemptId[]
     */
    public function getItemAttemptIds(): array
    {
        return array_map(
            static function (ItemAttempt $itemAttempt): ItemAttemptId {
                return $itemAttempt->getId();
            },
            $this->toArray()
        );
    }

    /**
     * @return string[]
     */
    public function getTestTakerIds(): array
    {
        return array_map(
            static function (ItemAttempt $itemAttempt): string {
                return $itemAttempt->getTestTakerId();
            },
            $this->toArray()
        );
    }

    public function hasTaskAreBookmarked(): bool
    {
        return 0 !== $this->filter(
            static function (ItemAttempt $itemAttempt): bool {
                return $itemAttempt->getTasks()->hasIsBookmarked();
            }
        )->count();
    }

    public function hasTaskAreUnscored(): bool
    {
        return 0 !== $this->filter(
            static function (ItemAttempt $itemAttempt): bool {
                return $itemAttempt->getTasks()->hasUnscored();
            }
        )->count();
    }
}
