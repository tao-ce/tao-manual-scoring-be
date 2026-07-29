<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\Test;
use App\Domain\Entity\TestAttempt;

class TestAttemptFactory
{
    public function createTestAttempt(
        string $taoDeliveryExecutionId,
        int $attempt,
        string $taoTestTakerId,
        Test $test
    ): TestAttempt {
        return new TestAttempt(
            $taoDeliveryExecutionId,
            $attempt,
            false,
            $taoTestTakerId,
            $test);


    }
}
