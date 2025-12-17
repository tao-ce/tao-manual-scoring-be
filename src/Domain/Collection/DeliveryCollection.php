<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\Delivery;

class DeliveryCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(Delivery::class, $elements);
    }

    /**
     * @return string[]
     */
    public function getDeliveryIds(): array
    {
        return array_map(
            static function (Delivery $delivery): string {
                return $delivery->getId()->asString();
            },
            $this->getValues()
        );
    }
}
