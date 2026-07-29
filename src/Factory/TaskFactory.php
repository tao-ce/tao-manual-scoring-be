<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\TestAttempt;
use App\Domain\ValueObject\TaskType;

readonly class TaskFactory
{
    public function createFromItemAttempt(
        ItemAttempt $itemAttempt,
        TaskType $type,
        SessionToken $sessionToken
    ): Task {
        $task = $this->create($type, $sessionToken);

        return $task->setItemAttempt($itemAttempt);
    }

    public function createFromTestAttempt(
        TestAttempt $testAttempt,
        TaskType $type,
        SessionToken $sessionToken,
    ): Task {
        $task = $this->create($type, $sessionToken);

        return $task->setTestAttempt($testAttempt);
    }

    private function create(
        TaskType $type,
        SessionToken $sessionToken
    ): Task {
        return new Task(
            $type,
            $sessionToken->getUserId(),
            $sessionToken->getId()->asString(),
            $sessionToken->isAppeal()
        );
    }
}
