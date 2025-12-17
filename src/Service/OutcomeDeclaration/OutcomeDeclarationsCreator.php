<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\OutcomeDeclaration;

use App\Domain\Entity\Item;
use App\Factory\OutcomeDeclarationFactory;

class OutcomeDeclarationsCreator
{
    public function createFromArray(array $outcomeDeclarations, Item $item): void {

        foreach ($outcomeDeclarations as $outcomeDeclarationData) {
            $item->addOutcomeDeclaration(
                OutcomeDeclarationFactory::createFromArray($outcomeDeclarationData)
            );
        }
    }
}
