<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Test;

use App\Model\Delivery;
use App\Factory\TestFactory;
use App\Repository\TestRepository;
use App\Service\OutcomeDeclaration\OutcomeDeclarationsCreator;

class DeliveryTestCreator
{
    public function __construct(
        private readonly TestFactory                $testFactory,
        private readonly TestRepository             $testRepository,
        private readonly OutcomeDeclarationsCreator $outcomeDeclarationsCreator
    ) { }

    public function createFromArray(array $rawTestData, Delivery $delivery): void
    {
        foreach ($rawTestData as $testData) {
            $this->createTestWithOutcomeDeclarations($testData, $delivery);
        }

        $this->testRepository->flush();
    }

    private function createTestWithOutcomeDeclarations(array $testData, Delivery $delivery): void
    {
        $test = $this->testFactory->create($delivery, $testData['locale']);
        $this->outcomeDeclarationsCreator->createFromArray($testData['outcomeDeclarations'], $test);

        $this->testRepository->persist($test);
    }
}
