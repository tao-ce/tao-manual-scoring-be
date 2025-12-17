<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

final class WorkProgressPerTaskType implements JsonSerializable
{
    private array $elements = [];

    public function toArray(): array
    {
        return array_map(
            static function (WorkProgress $workProgress): array {
                return $workProgress->toArray();
            },
            $this->elements
        );
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function add(string $taskType, WorkProgress $workProgress): void
    {
        if (isset($this->elements[$taskType])) {
            $this->elements[$taskType]->add($workProgress);
        } else {
            $this->elements[$taskType] = $workProgress;
        }
    }
}
