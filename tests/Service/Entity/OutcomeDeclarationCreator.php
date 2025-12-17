<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Item;
use App\Domain\Entity\OutcomeDeclaration;

class OutcomeDeclarationCreator extends AbstractEntityCreator
{
    public function create(
        string $qtiIdentifier,
        int $minimumValue,
        int $maximumValue,
        Item $item
    ): OutcomeDeclaration {
        $outcomeDeclaration = new OutcomeDeclaration($qtiIdentifier, $minimumValue, $maximumValue, $item);

        $this->entityManager->persist($outcomeDeclaration);
        $this->entityManager->flush();

        return $outcomeDeclaration;
    }
}
