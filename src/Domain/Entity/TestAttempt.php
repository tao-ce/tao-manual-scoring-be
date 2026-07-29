<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Id\TestAttemptId;

class TestAttempt extends AbstractAttempt
{
    public function __construct(
        string $taoDeliveryExecutionId,
        int    $attempt,
        bool   $current,
        string $taoTestTakerId,
        private readonly Test $test
    ) {
        parent::__construct($taoDeliveryExecutionId, $attempt, $current, $taoTestTakerId);
    }

    public function getId(): TestAttemptId
    {
        return $this->sanitizeId(TestAttemptId::class);
    }

    public function getTest(): Test
    {
        return $this->test;
    }
}
