<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\ScoringViolation;

class ScoringViolationCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(ScoringViolation::class, $elements);
    }
}
