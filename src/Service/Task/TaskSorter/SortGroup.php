<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\TaskSorter;

use App\Domain\Entity\SessionToken;
use App\Service\Task\TaskSorter\SortBy\SortByDeliveryId;
use App\Service\Task\TaskSorter\SortBy\SortByItemOrderNumber;
use App\Service\Task\TaskSorter\SortBy\SortByItemTitle;
use App\Service\Task\TaskSorter\SortBy\UnScoredFirst;

class SortGroup
{
    private const DATA_UNSCORED_FIRST = 'unscoredFirst';
    private const DATA_PRESENTATION_ORDER = 'presentationOrder';
    private const SORT_BY_TITLE = 'title';
    private const SORT_BY_ITEM = 'item';
    private const SORT_BY_DELIVERY = 'delivery';

    public function getSortGroup(SessionToken $sessionToken): array
    {
        $sortGroup = [];

        $unScoredFirst = $sessionToken->getDatum(self::DATA_UNSCORED_FIRST);
        if ('true' === $unScoredFirst || true === $unScoredFirst) {
            $sortGroup[] = UnScoredFirst::class;
        }

        //TODO: for now support of different sorting groups is not required, so we stick to deliveryId only
        if ($sessionToken->isScoringModeTest()) {
            $sortGroup[] = SortByDeliveryId::class;

            return $sortGroup;
        }

        $sortBy = $sessionToken->getDatum(self::DATA_PRESENTATION_ORDER);
        if (null !== $sortBy) {
            $sortGroup[] = match ($sortBy) {
                self::SORT_BY_TITLE => SortByItemTitle::class,
                self::SORT_BY_ITEM => SortByItemOrderNumber::class,
                self::SORT_BY_DELIVERY => SortByDeliveryId::class,
            };
            $sortGroup[] = match ($sortBy) {
                self::SORT_BY_TITLE, self::SORT_BY_ITEM => SortByDeliveryId::class,
                self::SORT_BY_DELIVERY => SortByItemOrderNumber::class,
            };

            return $sortGroup;
        }

        $sortGroup[] = SortByDeliveryId::class;
        $sortGroup[] = SortByItemOrderNumber::class;

        return $sortGroup;
    }
}
