<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;

final class DeliveryExecutionScoringCache
{
    /** @var array<string, DeliveryExecutionScoring|null> */
    private array $cache = [];

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->cache);
    }

    public function get(string $key): ?DeliveryExecutionScoring
    {
        return $this->cache[$key] ?? null;
    }

    public function set(string $key, ?DeliveryExecutionScoring $scoring): void
    {
        $this->cache[$key] = $scoring;
    }
}
