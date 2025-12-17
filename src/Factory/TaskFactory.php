<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\TaskType;

readonly class TaskFactory
{
    public function create(
        ItemAttempt $itemAttempt,
        TaskType $type,
        string $userId,
        string $sessionTokenId
    ): Task {
        return new Task($itemAttempt, $type, $userId, $sessionTokenId);
    }
}
