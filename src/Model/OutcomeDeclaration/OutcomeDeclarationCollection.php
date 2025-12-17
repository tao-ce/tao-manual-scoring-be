<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\OutcomeDeclaration;

use App\Collection\SerializableCollection;
use App\Factory\OutcomeDeclarationFactory;

class OutcomeDeclarationCollection extends SerializableCollection
{
    protected function getSupportedElement(): string
    {
        return OutcomeDeclaration::class;
    }

    public function sort(): self
    {
        $elements = $this->getValues();

        usort($elements, static function (OutcomeDeclaration $a, OutcomeDeclaration $b) {
            $sortableByA = $a->getInterpretation() ?: $a->getQtiIdentifier();
            $sortableByB = $b->getInterpretation() ?: $b->getQtiIdentifier();

            return strnatcasecmp($sortableByA, $sortableByB);
        });

        return new self($elements);
    }

    protected function jsonDeserializeElement(array $element): OutcomeDeclaration
    {
        return OutcomeDeclarationFactory::createFromData($element);
    }
}
