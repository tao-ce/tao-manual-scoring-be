<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Generator;

class DoctrineQueryCacheKeyGenerator
{
    private const DOCTRINE_CACHE_KEY_PREFIX = 'doctrine.query';

    public function generate(
        string $repositoryName,
        string $functionName,
        $suffix = null
    ): string {
        return sprintf(
            '%s.%s.%s%s',
            self::DOCTRINE_CACHE_KEY_PREFIX,
            str_replace(' ', '', $repositoryName),
            str_replace(' ', '', $functionName),
            str_replace(' ', '', (string)$suffix)
        );
    }
}
