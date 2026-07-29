<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\OutcomeDeclaration;

use App\Domain\Interface\OutcomeDeclarationsAwareEntityInterface;
use App\Factory\OutcomeDeclarationFactory;

class OutcomeDeclarationsCreator
{
    public function createFromArray(array $outcomeDeclarations, OutcomeDeclarationsAwareEntityInterface $entity): void {
        foreach ($outcomeDeclarations as $outcomeDeclarationData) {
            $entity->addOutcomeDeclaration(
                OutcomeDeclarationFactory::createFromArray($outcomeDeclarationData)
            );
        }
    }
}
