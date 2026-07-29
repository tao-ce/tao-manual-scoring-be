<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\Test;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;

class TestCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(Test::class, $elements);
    }
    public function getOutcomeDeclarations(): OutcomeDeclarationCollection
    {
        $outcomeDeclarations = new OutcomeDeclarationCollection();

        /** @var Test $test */
        foreach ($this as $test) {
            foreach ($test->getOutcomeDeclarations() as $outcomeDeclaration) {
                if ($outcomeDeclarations->contains($outcomeDeclaration)) {
                    continue;
                }

                $outcomeDeclarations->add($outcomeDeclaration);
            }
        }

        return $outcomeDeclarations;
    }

    /**
     * @return string[]
     */
    public function getTaoDeliveryIds(): array
    {
        return array_map(
            static function (Test $test): string {
                return $test->getTaoDeliveryId();
            },
            $this->toArray()
        );
    }
}
