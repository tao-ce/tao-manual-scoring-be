<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use App\Tests\Redis\RedisCallCollector;
use App\Tests\Sql\SqlQueryCollector;

trait SqlCountingTrait
{
    /**
     * @before
     */
    public function resumeSqlCounting(): void
    {
        SqlQueryCollector::resume();
        RedisCallCollector::resume();
    }

    /**
     * @after
     */
    public function pauseSqlCounting(): void
    {
        SqlQueryCollector::pause();
        RedisCallCollector::pause();
    }
}
