<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\TestAttempt;

use App\Domain\Entity\Test;
use App\Domain\Entity\TestAttempt;
use App\Factory\TestAttemptFactory;
use App\Repository\TestAttemptRepository;
use App\Repository\TestRepository;
use App\Service\Task\Exception\TestAttemptCreatorException;

readonly class TestAttemptCreator
{
    public function __construct(
        private TestAttemptFactory    $testAttemptFactory,
        private TestAttemptRepository $testAttemptRepository,
        private TestRepository        $testRepository,
        private TestAttemptUpdater    $testAttemptUpdater,
    ) { }

    public function create(
        string $deliveryExecutionId,
        int $attempt,
        string $testTakerId,
        array $testResponse,
        string $taoDeliveryId,
        string $tenantId,
        ?string $locale
    ): TestAttempt {

        $test = $this->testRepository->findByTaoDeliveryIdTenantAndLocale($taoDeliveryId, $tenantId, $locale);

        $this->testAttemptUpdater->updatePreviousTestAttemptToNotCurrent(
            $deliveryExecutionId,
            $attempt
        );

        if (!$this->validateTestResponse($testResponse, $test)) {
            TestAttemptCreatorException::fromTestQtiIdentifierDoesNotMatch(
                $testResponse['testIdentifier'],
                $test->getTestQtiIdentifier()
            );
        }

        return $this->createTestAttempt(
            $deliveryExecutionId,
            $attempt,
            $testTakerId,
            $test
        );
    }

    private function validateTestResponse(array $testResponse, Test $test): bool
    {
        return $testResponse['testIdentifier'] === $test->getTestQtiIdentifier();
    }

    private function createTestAttempt(
        string $deliveryExecutionId,
        int $attempt,
        string $testTakerId,
        Test $test
    ): TestAttempt {
        $testAttempt = $this->testAttemptFactory->createTestAttempt(
            $deliveryExecutionId,
            $attempt,
            $testTakerId,
            $test
        );

        $testAttempt->setCurrent(true);
        
        $this->testAttemptRepository->persist($testAttempt);
        $this->testAttemptRepository->flush();

        return $testAttempt;
    }
}
