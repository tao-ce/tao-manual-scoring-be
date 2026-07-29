<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Item;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;

class OutcomeDeclarationCreator extends AbstractEntityCreator
{
    public function create(
        string $qtiIdentifier,
        int $minimumValue,
        int $maximumValue,
        Item $item
    ): OutcomeDeclaration {
        $outcomeDeclaration = new OutcomeDeclaration(
            uniqid('outcome-declaration-', true),
            $qtiIdentifier,
            $minimumValue,
            $maximumValue
        );

        $item->addOutcomeDeclaration($outcomeDeclaration);
        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $outcomeDeclaration;
    }
}
