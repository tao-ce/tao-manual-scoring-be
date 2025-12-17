<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Doctrine\Type;

use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\JsonType;

class OutcomeDeclarationCollectionType  extends JsonType
{
    private const OUTCOME_DECLARATIONS_COLLECTION_TYPE = 'outcome_declarations_collection';

    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        return OutcomeDeclarationCollection::jsonDeserialize($value);
    }

    public function getName(): string
    {
        return self::OUTCOME_DECLARATIONS_COLLECTION_TYPE;
    }
}
