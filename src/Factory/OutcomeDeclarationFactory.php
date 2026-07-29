<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Factory\Exception\FactoryException;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use Ulid\Ulid;

class OutcomeDeclarationFactory
{
    public static function createFromArray(array $outcomeDeclarationData): OutcomeDeclaration
    {
        if ('' === $outcomeDeclarationData['qtiIdentifier']) {
            throw FactoryException::unableToCreate(
                OutcomeDeclaration::class,
                'QTI identifier cannot be empty'
            );
        }

        return new OutcomeDeclaration(
            $outcomeDeclarationData['id'] ?? (string)Ulid::generate(),
            $outcomeDeclarationData['qtiIdentifier'],
            (int) $outcomeDeclarationData['normalMinimum'],
            (int) $outcomeDeclarationData['normalMaximum'],
            !empty($outcomeDeclarationData['interpretation']) ? $outcomeDeclarationData['interpretation'] : null,
            !empty($outcomeDeclarationData['longInterpretation']) ? $outcomeDeclarationData['longInterpretation'] : null,
            !empty($outcomeDeclarationData['scoringScale']) ? $outcomeDeclarationData['scoringScale'] : [],
        );
    }

    public static function createFromData(array $outcomeDeclaration): OutcomeDeclaration
    {
        return new OutcomeDeclaration(
            $outcomeDeclaration['id'],
            $outcomeDeclaration['qtiIdentifier'],
            $outcomeDeclaration['minimumValue'],
            $outcomeDeclaration['maximumValue'],
            $outcomeDeclaration['interpretation'],
            $outcomeDeclaration['longInterpretation'],
            $outcomeDeclaration['scoringScale'] ?? []
        );
    }
}
