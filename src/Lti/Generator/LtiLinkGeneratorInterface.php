<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Generator;

use App\Domain\Entity\Task;
use App\Lti\Model\LtiLink;

interface LtiLinkGeneratorInterface
{
    public function generate(Task $task, array $parameters, string $scorerId, bool $isReadOnly = false): LtiLink;

    public function isSatisfiedBy(string $tenantType): bool;
}
